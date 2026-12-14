<?php

namespace App\Services;

use App\Models\Post;
use App\Models\PostImage;
use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class PostImageService
{
    /**
     * Validate, decode, resize, strip EXIF, and store uploaded images sequentially.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, PostImage>
     */
    public function storeForPost(Post $post, array $files, int $startPosition = 0): array
    {
        if ($files === []) {
            return [];
        }

        $disk = (string) config('images.disk', 'public');
        $directory = trim((string) config('images.directory', 'posts'), '/');
        $maxMegapixels = (int) config('images.max_megapixels', 25);
        $fullMaxEdge = (int) config('images.full_max_edge', 1600);
        $thumbMaxEdge = (int) config('images.thumb_max_edge', 480);
        $webpQuality = (int) config('images.webp_quality', 80);

        $subDir = $directory.'/'.now()->format('Y/m');
        $writtenPaths = [];
        $created = [];

        try {
            foreach (array_values($files) as $index => $file) {
                $realPath = $file->getRealPath();
                if ($realPath === false) {
                    throw ValidationException::withMessages([
                        "images.{$index}" => 'Invalid or unreadable image file.',
                    ]);
                }

                $info = @getimagesize($realPath);
                if ($info === false) {
                    throw ValidationException::withMessages([
                        "images.{$index}" => 'Invalid or unsupported image file.',
                    ]);
                }

                [$width, $height, $imageType] = $info;
                if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
                    || $width <= 0
                    || $height <= 0
                ) {
                    throw ValidationException::withMessages([
                        "images.{$index}" => 'Only JPEG, PNG, and WebP images are allowed.',
                    ]);
                }

                if (($width * $height) > ($maxMegapixels * 1_000_000)) {
                    throw ValidationException::withMessages([
                        "images.{$index}" => "Image exceeds the maximum resolution of {$maxMegapixels} megapixels.",
                    ]);
                }

                $src = $this->decodeImage($realPath, $imageType, $index);

                try {
                    if ($imageType === IMAGETYPE_JPEG) {
                        $src = $this->applyExifOrientation($src, $realPath);
                    }

                    if (! imageistruecolor($src)) {
                        imagepalettetotruecolor($src);
                    }

                    $baseName = Str::random(32);
                    $fullPath = "{$subDir}/{$baseName}.webp";
                    $thumbPath = "{$subDir}/{$baseName}_thumb.webp";

                    [$fullBytes, $fullWidth, $fullHeight] = $this->scaleAndEncodeWebp($src, $fullMaxEdge, $webpQuality);
                    if (! Storage::disk($disk)->put($fullPath, $fullBytes)) {
                        throw new \RuntimeException('Failed to write full image to storage.');
                    }
                    $writtenPaths[] = $fullPath;
                    $sizeBytes = strlen($fullBytes);
                    unset($fullBytes);

                    [$thumbBytes] = $this->scaleAndEncodeWebp($src, $thumbMaxEdge, $webpQuality);
                    if (! Storage::disk($disk)->put($thumbPath, $thumbBytes)) {
                        throw new \RuntimeException('Failed to write thumbnail image to storage.');
                    }
                    $writtenPaths[] = $thumbPath;
                    unset($thumbBytes);

                    $created[] = $post->images()->create([
                        'path' => $fullPath,
                        'thumb_path' => $thumbPath,
                        'width' => $fullWidth,
                        'height' => $fullHeight,
                        'size_bytes' => $sizeBytes,
                        'position' => $startPosition + $index,
                    ]);
                } finally {
                    unset($src);
                }
            }
        } catch (ValidationException $e) {
            $this->cleanupPaths($disk, $writtenPaths);
            throw $e;
        } catch (Throwable $e) {
            $this->cleanupPaths($disk, $writtenPaths);

            throw ValidationException::withMessages([
                'images' => 'Failed to process uploaded images. Please try again.',
            ]);
        }

        return $created;
    }

    private function decodeImage(string $realPath, int $imageType, int $index): GdImage
    {
        $image = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages([
                "images.{$index}" => 'Could not decode image file.',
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
                throw new \RuntimeException('Failed to encode WebP image.');
            }

            return [$bytes, $targetW, $targetH];
        } finally {
            if ($canvas !== $source) {
                unset($canvas);
            }
        }
    }

    /**
     * Delete PostImage database records and their corresponding stored files.
     *
     * @param  Collection<int, PostImage>  $images
     */
    public function deleteImages(Collection $images): void
    {
        if ($images->isEmpty()) {
            return;
        }

        $disk = (string) config('images.disk', 'public');
        $paths = $images
            ->flatMap(fn (PostImage $image) => [$image->path, $image->thumb_path])
            ->filter()
            ->unique()
            ->values()
            ->all();

        PostImage::whereIn('id', $images->pluck('id')->all())->delete();

        $this->cleanupPaths($disk, $paths);
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function cleanupPaths(string $disk, array $paths): void
    {
        if ($paths !== []) {
            Storage::disk($disk)->delete($paths);
        }
    }
}
