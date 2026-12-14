<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class CommentImageService
{
    /**
     * Validate, decode, resize, strip EXIF, and store a comment image + thumbnail as WebP.
     *
     * @return array{path: string, thumb_path: string, width: int, height: int}
     */
    public function store(UploadedFile $file, string $errorKey = 'image'): array
    {
        $disk = (string) config('images.disk', 'public');
        $directory = trim((string) config('images.comment_directory', 'comments'), '/');
        $maxMegapixels = (int) config('images.max_megapixels', 25);
        $fullMaxEdge = (int) config('images.comment_full_max_edge', 1600);
        $thumbMaxEdge = (int) config('images.comment_thumb_max_edge', 480);
        $webpQuality = (int) config('images.comment_webp_quality', 80);

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages([
                $errorKey => 'Invalid or unreadable image file.',
            ]);
        }

        $info = @getimagesize($realPath);
        if ($info === false) {
            throw ValidationException::withMessages([
                $errorKey => 'Invalid or unsupported image file.',
            ]);
        }

        [$width, $height, $imageType] = $info;
        if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $width <= 0
            || $height <= 0
        ) {
            throw ValidationException::withMessages([
                $errorKey => 'Only JPEG, PNG, and WebP images are allowed.',
            ]);
        }

        if (($width * $height) > ($maxMegapixels * 1_000_000)) {
            throw ValidationException::withMessages([
                $errorKey => "Image exceeds the maximum resolution of {$maxMegapixels} megapixels.",
            ]);
        }

        $src = $this->decodeImage($realPath, $imageType, $errorKey);
        $writtenPaths = [];

        try {
            if ($imageType === IMAGETYPE_JPEG) {
                $src = $this->applyExifOrientation($src, $realPath);
            }

            if (! imageistruecolor($src)) {
                imagepalettetotruecolor($src);
            }

            $subDir = $directory.'/'.now()->format('Y/m');
            $baseName = Str::random(32);
            $fullPath = "{$subDir}/{$baseName}.webp";
            $thumbPath = "{$subDir}/{$baseName}_thumb.webp";

            [$fullBytes, $fullWidth, $fullHeight] = $this->scaleAndEncodeWebp($src, $fullMaxEdge, $webpQuality);
            if (! Storage::disk($disk)->put($fullPath, $fullBytes)) {
                throw new \RuntimeException('Failed to write full comment image to storage.');
            }
            $writtenPaths[] = $fullPath;
            unset($fullBytes);

            [$thumbBytes] = $this->scaleAndEncodeWebp($src, $thumbMaxEdge, $webpQuality);
            if (! Storage::disk($disk)->put($thumbPath, $thumbBytes)) {
                throw new \RuntimeException('Failed to write comment thumbnail image to storage.');
            }
            $writtenPaths[] = $thumbPath;
            unset($thumbBytes);

            return [
                'path' => $fullPath,
                'thumb_path' => $thumbPath,
                'width' => $fullWidth,
                'height' => $fullHeight,
            ];
        } catch (ValidationException $e) {
            $this->cleanupPaths($writtenPaths);
            throw $e;
        } catch (Throwable) {
            $this->cleanupPaths($writtenPaths);

            throw ValidationException::withMessages([
                $errorKey => 'Failed to process uploaded image. Please try again.',
            ]);
        } finally {
            unset($src);
        }
    }

    /**
     * @param  array<int, string|null>  $paths
     */
    public function cleanupPaths(array $paths): void
    {
        $filtered = array_values(array_filter($paths));
        if ($filtered !== []) {
            Storage::disk((string) config('images.disk', 'public'))->delete($filtered);
        }
    }

    private function decodeImage(string $realPath, int $imageType, string $errorKey): GdImage
    {
        $image = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages([
                $errorKey => 'Could not decode image file.',
            ]);
        }

        return $image;
    }

    private function applyExifOrientation(GdImage $image, string $realPath): GdImage
    {
        if (! function_exists('exif_read_data')) {
            return $image;
        }

        $exif = @exif_read_data($realPath);
        $orientation = $exif['Orientation'] ?? null;

        $angle = match ($orientation) {
            3 => 180,
            6 => -90,
            8 => 90,
            default => null,
        };

        if ($angle === null) {
            return $image;
        }

        $rotated = @imagerotate($image, $angle, 0);
        if ($rotated instanceof GdImage) {
            unset($image);

            return $rotated;
        }

        return $image;
    }

    /**
     * @return array{0: string, 1: int, 2: int}
     */
    private function scaleAndEncodeWebp(GdImage $source, int $maxEdge, int $quality): array
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $longest = max($srcW, $srcH);

        $canvas = $source;
        $targetW = $srcW;
        $targetH = $srcH;

        if ($longest > $maxEdge) {
            $scale = $maxEdge / $longest;
            $targetW = max(1, (int) round($srcW * $scale));
            $targetH = max(1, (int) round($srcH * $scale));

            $canvas = imagecreatetruecolor($targetW, $targetH);
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $transparent);
            imagecopyresampled($canvas, $source, 0, 0, 0, 0, $targetW, $targetH, $srcW, $srcH);
        } else {
            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
        }

        try {
            ob_start();
            $ok = imagewebp($canvas, null, $quality);
            $bytes = ob_get_clean();

            if (! $ok || $bytes === false) {
                throw new \RuntimeException('Failed to encode WebP comment image.');
            }

            return [$bytes, $targetW, $targetH];
        } finally {
            if ($canvas !== $source) {
                unset($canvas);
            }
        }
    }
}
