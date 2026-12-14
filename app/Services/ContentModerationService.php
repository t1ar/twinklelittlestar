<?php

namespace App\Services;

use App\Models\ModerationEvent;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ContentModerationService
{
    public function activeDriver(): string
    {
        if (! config('moderation.enabled', true)) {
            return 'disabled';
        }

        $configured = (string) config('moderation.driver', 'auto');
        $hasKey = trim((string) config('services.openai.api_key', '')) !== '';

        if ($configured === 'openai' && $hasKey) {
            return 'openai';
        }

        if ($configured === 'auto' && $hasKey) {
            return 'openai';
        }

        return 'local';
    }

    /**
     * @param  array<int, string|null>  $texts
     * @param  array<int, UploadedFile|null>  $files
     * @param  array{user_id?: int|null, community_id?: int|null, content_type?: string}  $context
     */
    public function assertAllowed(array $texts, array $files, string $errorField, array $context = []): void
    {
        $driver = $this->activeDriver();
        if ($driver === 'disabled') {
            return;
        }

        $combinedText = trim(implode("\n\n", array_filter(array_map(
            fn ($t) => trim((string) $t),
            $texts
        ))));

        $validFiles = array_values(array_filter(
            $files,
            fn ($file) => $file instanceof UploadedFile
        ));

        if ($combinedText === '' && $validFiles === []) {
            return;
        }

        $userId = $context['user_id'] ?? null;
        $communityId = $context['community_id'] ?? null;
        $contentType = (string) ($context['content_type'] ?? 'post');
        $excerpt = $this->makeExcerpt($combinedText, count($validFiles));

        if ($combinedText !== '' && $this->matchesBlockedKeyword($combinedText)) {
            $this->recordEvent($userId, $communityId, $contentType, 'local', 'blocked', ['blocked_keyword'], null, null, $excerpt);

            throw ValidationException::withMessages([
                $errorField => 'Your submission contains language that is not allowed on Twinkle Little Star.',
            ]);
        }

        if ($driver !== 'openai') {
            return;
        }

        $this->checkWithOpenAi($combinedText, $validFiles, $errorField, $userId, $communityId, $contentType, $excerpt);
    }

    private function matchesBlockedKeyword(string $text): bool
    {
        $keywords = (array) config('moderation.blocked_keywords', []);

        if (config('moderation.use_default_blocked_keywords', true)) {
            $keywords = array_merge($keywords, (array) config('moderation.default_blocked_keywords', []));
        }

        $keywords = array_values(array_unique(array_filter(array_map(
            fn ($word) => trim((string) $word),
            $keywords
        ))));

        if ($keywords === []) {
            return false;
        }

        $normalizedText = $this->normalizeForKeywordMatch($text);
        $deobfuscatedText = $this->deobfuscateSeparators($text);
        $eligibleNormalizedKeywords = [];

        foreach ($keywords as $kw) {
            $pattern = '/(?<![\p{L}\p{N}])'.preg_quote($kw, '/').'(?![\p{L}\p{N}])/iu';
            if (preg_match($pattern, $text) === 1) {
                return true;
            }

            if (mb_strlen($kw) >= 4) {
                $normalizedKw = $this->normalizeForKeywordMatch($kw);
                if (mb_strlen($normalizedKw) >= 4) {
                    $eligibleNormalizedKeywords[] = $normalizedKw;
                    $normalizedPattern = '/(?<![\p{L}\p{N}])'.preg_quote($normalizedKw, '/').'(?![\p{L}\p{N}])/iu';
                    if (
                        preg_match($normalizedPattern, $normalizedText) === 1
                        || preg_match($normalizedPattern, $deobfuscatedText) === 1
                    ) {
                        return true;
                    }
                }
            }
        }

        return $this->matchesAsteriskCensoredKeyword($text, array_values(array_unique($eligibleNormalizedKeywords)));
    }

    private function normalizeForKeywordMatch(string $value): string
    {
        $lower = mb_strtolower($value);
        $mapped = strtr($lower, [
            '@' => 'a',
            '4' => 'a',
            '3' => 'e',
            '1' => 'i',
            '0' => 'o',
            '5' => 's',
            '$' => 's',
            '7' => 't',
            '6' => 'g',
            '8' => 'b',
            '2' => 'z',
        ]);
        $mapped = (string) preg_replace('/(?<=[\p{L}\p{N}])[!|](?=[\p{L}\p{N}])/u', 'i', $mapped);

        return (string) preg_replace('/([\p{L}])\1+/u', '$1', $mapped);
    }

    private function deobfuscateSeparators(string $text): string
    {
        $stripped = (string) preg_replace(
            '/(?<=[\p{L}\p{N}@$!|])[.\-_~\'`]+(?=[\p{L}\p{N}@$!|])/u',
            '',
            $text
        );

        $collapsedSpaces = (string) preg_replace_callback(
            '/(?<![\p{L}\p{N}])(?:[\p{L}\p{N}@$!|]\s+){2,}[\p{L}\p{N}@$!|](?![\p{L}\p{N}])/u',
            fn (array $matches) => (string) preg_replace('/\s+/u', '', $matches[0]),
            $stripped
        );

        return $this->normalizeForKeywordMatch($collapsedSpaces);
    }

    /**
     * @param  array<int, string>  $normalizedKeywords
     */
    private function matchesAsteriskCensoredKeyword(string $text, array $normalizedKeywords): bool
    {
        if (! str_contains($text, '*') || $normalizedKeywords === []) {
            return false;
        }

        $keywordsByLength = [];
        foreach ($normalizedKeywords as $kw) {
            $len = mb_strlen($kw);
            if ($len >= 4) {
                $keywordsByLength[$len][] = $kw;
            }
        }

        if ($keywordsByLength === []) {
            return false;
        }

        $tokens = preg_split('/\s+/u', $text, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        foreach ($tokens as $rawToken) {
            $token = trim($rawToken, ".,!?;:()[]{}\"'");
            if (! str_contains($token, '*') || mb_strlen($token) < 4) {
                continue;
            }

            $normalizedToken = $this->normalizeForKeywordMatch($token);
            $tokenLen = mb_strlen($normalizedToken);
            if (! isset($keywordsByLength[$tokenLen])) {
                continue;
            }

            if (preg_match_all('/\p{L}/u', $normalizedToken) < 2) {
                continue;
            }

            $chars = mb_str_split($normalizedToken);
            $regex = '/^'.implode('', array_map(
                fn (string $ch) => $ch === '*' ? '[\p{L}]' : preg_quote($ch, '/'),
                $chars
            )).'$/u';

            foreach ($keywordsByLength[$tokenLen] as $kw) {
                if (preg_match($regex, $kw) === 1) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * @param  array<int, UploadedFile>  $files
     */
    private function checkWithOpenAi(
        string $combinedText,
        array $files,
        string $errorField,
        ?int $userId,
        ?int $communityId,
        string $contentType,
        ?string $excerpt,
    ): void {
        $textItem = $combinedText !== ''
            ? [
                'type' => 'text',
                'text' => Str::limit($combinedText, 12000, ''),
            ]
            : null;

        $encodedImages = [];
        foreach ($files as $file) {
            $dataUri = $this->encodeImageForModeration($file);
            if ($dataUri !== null) {
                $encodedImages[] = [
                    'type' => 'image_url',
                    'image_url' => ['url' => $dataUri],
                ];
            }
        }

        $payloads = [];
        if ($encodedImages === []) {
            if ($textItem !== null) {
                $payloads[] = [$textItem];
            }
        } else {
            foreach ($encodedImages as $index => $imageItem) {
                $payload = [];
                if ($index === 0 && $textItem !== null) {
                    $payload[] = $textItem;
                }
                $payload[] = $imageItem;
                $payloads[] = $payload;
            }
        }

        if ($payloads === []) {
            return;
        }

        $apiKey = (string) config('services.openai.api_key', '');
        $endpoint = (string) config('moderation.openai.endpoint', 'https://api.openai.com/v1/moderations');
        $model = (string) config('moderation.openai.model', 'omni-moderation-latest');
        $timeout = max(1, (int) config('moderation.openai.timeout', 15));
        $failClosed = (bool) config('moderation.fail_closed', false);
        $thresholds = (array) config('moderation.thresholds', []);

        foreach ($payloads as $input) {
            try {
                $response = Http::withToken($apiKey)
                    ->timeout($timeout)
                    ->acceptJson()
                    ->post($endpoint, [
                        'model' => $model,
                        'input' => $input,
                    ]);
            } catch (Throwable $e) {
                Log::warning('OpenAI moderation request exception', [
                    'message' => $e->getMessage(),
                    'content_type' => $contentType,
                    'user_id' => $userId,
                ]);

                $this->handleApiFailure($errorField, $failClosed, $userId, $communityId, $contentType, $excerpt);

                return;
            }

            if (! $response->successful()) {
                Log::warning('OpenAI moderation API returned error status', [
                    'status' => $response->status(),
                    'body' => Str::limit($response->body(), 500),
                    'content_type' => $contentType,
                    'user_id' => $userId,
                ]);

                $this->handleApiFailure($errorField, $failClosed, $userId, $communityId, $contentType, $excerpt);

                return;
            }

            $result = (array) $response->json('results.0', []);
            $flagged = (bool) ($result['flagged'] ?? false);
            $categoriesMap = (array) ($result['categories'] ?? []);
            $scoresMap = (array) ($result['category_scores'] ?? []);

            $triggered = [];
            foreach ($categoriesMap as $category => $isFlagged) {
                if ($isFlagged === true) {
                    $triggered[] = (string) $category;
                }
            }

            foreach ($thresholds as $category => $threshold) {
                $score = (float) ($scoresMap[$category] ?? 0.0);
                if ($score >= (float) $threshold) {
                    $triggered[] = (string) $category;
                }
            }

            $triggered = array_values(array_unique($triggered));
            $maxScore = $scoresMap !== []
                ? round((float) max(array_map('floatval', $scoresMap)), 4)
                : null;

            if ($flagged || $triggered !== []) {
                $loggedCategories = $triggered !== [] ? $triggered : ['flagged'];
                $this->recordEvent($userId, $communityId, $contentType, 'openai', 'blocked', $loggedCategories, $scoresMap, $maxScore, $excerpt);

                $readable = $this->formatCategories($loggedCategories);

                throw ValidationException::withMessages([
                    $errorField => "Your submission was blocked by automated safety moderation ({$readable}).",
                ]);
            }
        }
    }

    private function handleApiFailure(
        string $errorField,
        bool $failClosed,
        ?int $userId,
        ?int $communityId,
        string $contentType,
        ?string $excerpt,
    ): void {
        $decision = $failClosed ? 'blocked' : 'error_bypassed';
        $this->recordEvent($userId, $communityId, $contentType, 'openai', $decision, ['api_error'], null, null, $excerpt);

        if ($failClosed) {
            throw ValidationException::withMessages([
                $errorField => 'Content moderation is temporarily unavailable. Please try again in a moment.',
            ]);
        }
    }

    private function encodeImageForModeration(UploadedFile $file): ?string
    {
        $realPath = $file->getRealPath();
        if ($realPath === false) {
            return null;
        }

        $info = @getimagesize($realPath);
        if ($info === false) {
            return null;
        }

        [$srcW, $srcH, $imageType] = $info;
        if ($srcW <= 0 || $srcH <= 0) {
            return null;
        }

        $src = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (! $src instanceof GdImage) {
            return null;
        }

        try {
            $maxEdge = max(128, (int) config('moderation.image_max_edge', 512));
            $longest = max($srcW, $srcH);
            $scale = $longest > $maxEdge ? ($maxEdge / $longest) : 1.0;
            $targetW = max(1, (int) round($srcW * $scale));
            $targetH = max(1, (int) round($srcH * $scale));

            $canvas = imagecreatetruecolor($targetW, $targetH);
            $white = imagecolorallocate($canvas, 255, 255, 255);
            imagefill($canvas, 0, 0, $white);
            imagecopyresampled($canvas, $src, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);

            try {
                ob_start();
                $ok = imagejpeg($canvas, null, 75);
                $bytes = ob_get_clean();

                if (! $ok || $bytes === false) {
                    return null;
                }

                return 'data:image/jpeg;base64,'.base64_encode($bytes);
            } finally {
                unset($canvas);
            }
        } finally {
            unset($src);
        }
    }

    /**
     * @param  array<int, string>  $categories
     */
    private function formatCategories(array $categories): string
    {
        $labels = array_map(fn (string $cat) => match (true) {
            $cat === 'sexual/minors' => 'child safety',
            str_starts_with($cat, 'sexual') => 'adult/NSFW content',
            $cat === 'violence/graphic' => 'graphic violence',
            str_starts_with($cat, 'violence') => 'violence',
            str_starts_with($cat, 'hate') => 'hate speech',
            str_starts_with($cat, 'harassment') => 'harassment',
            str_starts_with($cat, 'self-harm') => 'self-harm',
            str_starts_with($cat, 'illicit') => 'dangerous/illicit content',
            default => 'policy violation',
        }, $categories);

        return implode(', ', array_values(array_unique($labels)));
    }

    private function makeExcerpt(string $text, int $imageCount): ?string
    {
        $parts = [];
        if ($text !== '') {
            $parts[] = Str::limit($text, 180);
        }
        if ($imageCount > 0) {
            $parts[] = $imageCount === 1 ? '[1 image]' : "[{$imageCount} images]";
        }

        if ($parts === []) {
            return null;
        }

        return Str::limit(implode(' ', $parts), 240);
    }

    /**
     * @param  array<int, string>  $categories
     * @param  array<string, mixed>|null  $scores
     */
    private function recordEvent(
        ?int $userId,
        ?int $communityId,
        string $contentType,
        string $driver,
        string $decision,
        array $categories,
        ?array $scores,
        ?float $maxScore,
        ?string $excerpt,
    ): void {
        ModerationEvent::create([
            'user_id' => $userId,
            'community_id' => $communityId,
            'content_type' => $contentType,
            'driver' => $driver,
            'decision' => $decision,
            'categories' => $categories,
            'scores' => $scores,
            'max_score' => $maxScore,
            'excerpt' => $excerpt,
        ]);
    }
}
