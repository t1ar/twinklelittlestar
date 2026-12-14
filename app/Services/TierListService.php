<?php

namespace App\Services;

use App\Models\Post;
use App\Models\TierList;
use App\Models\TierListItem;
use App\Models\TierListTier;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Throwable;

class TierListService
{
    /**
     * @return array{
     *     title: ?string,
     *     remixed_from_post_id: ?int,
     *     tiers: array<int, array{client_id: string, label: string, color: string}>,
     *     items: array<int, array{label: ?string, tier_client_id: ?string, upload_file: ?UploadedFile, source_item: ?TierListItem}>,
     *     moderation_texts: array<int, string>,
     *     moderation_files: array<int, UploadedFile>
     * }
     */
    public function validateAndParsePayload(Request $request, User $user): array
    {
        $rawPayload = $request->input('tierlist_payload');
        if (! is_string($rawPayload) || trim($rawPayload) === '') {
            throw ValidationException::withMessages([
                'tierlist' => 'Tier list data is missing.',
            ]);
        }

        $decoded = json_decode($rawPayload, true);
        if (! is_array($decoded)) {
            throw ValidationException::withMessages([
                'tierlist' => 'Tier list data is invalid.',
            ]);
        }

        $minTiers = (int) config('images.tierlist_min_tiers', 2);
        $maxTiers = (int) config('images.tierlist_max_tiers', 10);
        $maxItems = (int) config('images.tierlist_max_items', 30);
        $maxImages = (int) config('images.tierlist_max_images', 20);
        $maxUploadKb = (int) config('images.tierlist_max_upload_kb', 3072);
        $allowedMimes = implode(',', config('images.allowed_mimes', ['jpeg', 'jpg', 'png', 'webp']));

        $title = isset($decoded['title']) ? trim((string) $decoded['title']) : '';
        if (mb_strlen($title) > 200) {
            throw ValidationException::withMessages([
                'tierlist' => 'Tier list heading may not exceed 200 characters.',
            ]);
        }

        $remixedFromPostId = isset($decoded['remixed_from_post_id']) && $decoded['remixed_from_post_id'] !== null && $decoded['remixed_from_post_id'] !== ''
            ? (int) $decoded['remixed_from_post_id']
            : null;

        $sourceItemsById = [];
        if ($remixedFromPostId !== null) {
            $sourcePost = Post::query()
                ->with(['community', 'tierList.items'])
                ->find($remixedFromPostId);

            if ($sourcePost === null
                || ! $sourcePost->isApproved()
                || $sourcePost->tierList === null
                || $sourcePost->community === null
                || ! $sourcePost->community->canViewContent($user)
            ) {
                throw ValidationException::withMessages([
                    'tierlist' => 'The original tier list you are remixing is no longer accessible.',
                ]);
            }

            foreach ($sourcePost->tierList->items as $srcItem) {
                $sourceItemsById[$srcItem->id] = $srcItem;
            }
        }

        $rawTiers = $decoded['tiers'] ?? null;
        if (! is_array($rawTiers) || count($rawTiers) < $minTiers || count($rawTiers) > $maxTiers) {
            throw ValidationException::withMessages([
                'tierlist' => "A tier list must have between {$minTiers} and {$maxTiers} tier rows.",
            ]);
        }

        $parsedTiers = [];
        $validClientIds = [];
        $moderationTexts = [];

        if ($title !== '') {
            $moderationTexts[] = $title;
        }

        foreach ($rawTiers as $idx => $tier) {
            if (! is_array($tier)) {
                throw ValidationException::withMessages([
                    'tierlist' => 'Invalid tier row format.',
                ]);
            }

            $clientId = trim((string) ($tier['client_id'] ?? ''));
            $label = trim((string) ($tier['label'] ?? ''));
            $color = trim((string) ($tier['color'] ?? 'slate'));

            if ($clientId === '' || isset($validClientIds[$clientId])) {
                throw ValidationException::withMessages([
                    'tierlist' => 'Each tier row must have a unique identifier.',
                ]);
            }

            if ($label === '' || mb_strlen($label) > 40) {
                throw ValidationException::withMessages([
                    'tierlist' => 'Each tier label must be between 1 and 40 characters.',
                ]);
            }

            if (! in_array($color, TierListTier::COLORS, true)) {
                $color = 'slate';
            }

            $validClientIds[$clientId] = true;
            $parsedTiers[] = [
                'client_id' => $clientId,
                'label' => $label,
                'color' => $color,
            ];
            $moderationTexts[] = $label;
        }

        $rawItems = $decoded['items'] ?? null;
        if (! is_array($rawItems) || count($rawItems) < 2 || count($rawItems) > $maxItems) {
            throw ValidationException::withMessages([
                'tierlist' => "A tier list must have between 2 and {$maxItems} items.",
            ]);
        }

        $uploadedFilesMap = $request->file('tierlist_images', []);
        if (! is_array($uploadedFilesMap)) {
            $uploadedFilesMap = [];
        }

        $parsedItems = [];
        $moderationFiles = [];
        $imageCount = 0;
        $rankedCount = 0;

        foreach ($rawItems as $item) {
            if (! is_array($item)) {
                throw ValidationException::withMessages([
                    'tierlist' => 'Invalid tier list item format.',
                ]);
            }

            $label = isset($item['label']) ? trim((string) $item['label']) : '';
            if (mb_strlen($label) > 80) {
                throw ValidationException::withMessages([
                    'tierlist' => 'Item labels may not exceed 80 characters.',
                ]);
            }

            $tierClientId = isset($item['tier_client_id']) && $item['tier_client_id'] !== '' && $item['tier_client_id'] !== null
                ? trim((string) $item['tier_client_id'])
                : null;

            if ($tierClientId !== null && ! isset($validClientIds[$tierClientId])) {
                throw ValidationException::withMessages([
                    'tierlist' => 'One or more items reference an unknown tier row.',
                ]);
            }

            if ($tierClientId !== null) {
                $rankedCount++;
            }

            $uploadKey = isset($item['upload_key']) ? trim((string) $item['upload_key']) : '';
            $uploadFile = null;
            if ($uploadKey !== '' && isset($uploadedFilesMap[$uploadKey]) && $uploadedFilesMap[$uploadKey] instanceof UploadedFile) {
                $candidate = $uploadedFilesMap[$uploadKey];
                $v = Validator::make(
                    ['file' => $candidate],
                    ['file' => ['file', 'image', "mimes:{$allowedMimes}", "max:{$maxUploadKb}"]]
                );

                if ($v->fails()) {
                    throw ValidationException::withMessages([
                        'tierlist' => $v->errors()->first('file') ?: 'Invalid tier list tile image.',
                    ]);
                }

                $uploadFile = $candidate;
                $moderationFiles[] = $candidate;
            }

            $sourceItem = null;
            if ($uploadFile === null && isset($item['source_item_id']) && $item['source_item_id'] !== null && $item['source_item_id'] !== '') {
                $srcId = (int) $item['source_item_id'];
                if (! isset($sourceItemsById[$srcId])) {
                    throw ValidationException::withMessages([
                        'tierlist' => 'Referenced remix item does not belong to the original tier list.',
                    ]);
                }
                $sourceItem = $sourceItemsById[$srcId];
            }

            $hasImage = $uploadFile !== null || ($sourceItem !== null && ! empty($sourceItem->image_path));
            if ($hasImage) {
                $imageCount++;
            }

            if ($label === '' && ! $hasImage) {
                throw ValidationException::withMessages([
                    'tierlist' => 'Every tier list item must have a label or an image.',
                ]);
            }

            if ($label !== '') {
                $moderationTexts[] = $label;
            }

            $parsedItems[] = [
                'label' => $label !== '' ? $label : null,
                'tier_client_id' => $tierClientId,
                'upload_file' => $uploadFile,
                'source_item' => $sourceItem,
            ];
        }

        if ($imageCount > $maxImages) {
            throw ValidationException::withMessages([
                'tierlist' => "A tier list may include at most {$maxImages} image tiles.",
            ]);
        }

        if ($rankedCount < 1) {
            throw ValidationException::withMessages([
                'tierlist' => 'Place at least one item into a tier row before publishing.',
            ]);
        }

        return [
            'title' => $title !== '' ? $title : null,
            'remixed_from_post_id' => $remixedFromPostId,
            'tiers' => $parsedTiers,
            'items' => $parsedItems,
            'moderation_texts' => $moderationTexts,
            'moderation_files' => $moderationFiles,
        ];
    }

    /**
     * @param  array<string, mixed>  $parsed
     */
    public function createForPost(Post $post, array $parsed, TierListImageService $imageService): TierList
    {
        $writtenPaths = [];

        try {
            $tierList = $post->tierList()->create([
                'title' => $parsed['title'],
                'remixed_from_post_id' => $parsed['remixed_from_post_id'],
            ]);

            $tierIdMap = [];
            foreach ($parsed['tiers'] as $pos => $tierData) {
                $tier = $tierList->tiers()->create([
                    'label' => $tierData['label'],
                    'color' => $tierData['color'],
                    'position' => $pos,
                ]);
                $tierIdMap[$tierData['client_id']] = $tier->id;
            }

            foreach ($parsed['items'] as $pos => $itemData) {
                $imagePath = null;
                $width = null;
                $height = null;

                if ($itemData['upload_file'] instanceof UploadedFile) {
                    $stored = $imageService->storeTile($itemData['upload_file'], 'tierlist');
                    $imagePath = $stored['path'];
                    $width = $stored['width'];
                    $height = $stored['height'];
                    $writtenPaths[] = $imagePath;
                } elseif ($itemData['source_item'] instanceof TierListItem && ! empty($itemData['source_item']->image_path)) {
                    $copied = $imageService->copyTile(
                        $itemData['source_item']->image_path,
                        $itemData['source_item']->width,
                        $itemData['source_item']->height
                    );
                    if ($copied !== null) {
                        $imagePath = $copied['path'];
                        $width = $copied['width'];
                        $height = $copied['height'];
                        $writtenPaths[] = $imagePath;
                    }
                }

                $tierId = $itemData['tier_client_id'] !== null
                    ? ($tierIdMap[$itemData['tier_client_id']] ?? null)
                    : null;

                $tierList->items()->create([
                    'tier_list_tier_id' => $tierId,
                    'label' => $itemData['label'],
                    'image_path' => $imagePath,
                    'width' => $width,
                    'height' => $height,
                    'position' => $pos,
                ]);
            }

            return $tierList;
        } catch (Throwable $e) {
            $imageService->cleanupPaths($writtenPaths);
            throw $e;
        }
    }

    /**
     * @return array<string, mixed>
     */
    public function buildRemixSeed(Post $sourcePost): array
    {
        $sourcePost->loadMissing(['tierList.tiers', 'tierList.items']);
        $tierList = $sourcePost->tierList;

        $tiers = $tierList->tiers->values()->map(fn (TierListTier $tier, int $idx) => [
            'client_id' => 'tier_'.($idx + 1),
            'label' => $tier->label,
            'color' => $tier->color,
        ])->all();

        $items = $tierList->items->values()->map(fn (TierListItem $item, int $idx) => [
            'id' => 'remix_'.($idx + 1),
            'label' => $item->label ?? '',
            'tier_client_id' => null,
            'preview_url' => $item->image_url,
            'upload_key' => null,
            'source_item_id' => $item->id,
        ])->all();

        return [
            'remixed_from_post_id' => $sourcePost->id,
            'remixed_from_title' => $sourcePost->title,
            'title' => $tierList->title ?? '',
            'tiers' => $tiers,
            'items' => $items,
        ];
    }
}
