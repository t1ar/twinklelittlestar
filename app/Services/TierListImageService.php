<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class TierListImageService
{
    /**
     * @return array{path: string, width: int, height: int}
     */
    public function storeTile(UploadedFile $file, string $errorKey = 'tierlist'): array
    {
        $disk = (string) config('images.disk', 'public');
        $directory = trim((string) config('images.tierlist_directory', 'tierlists'), '/');
        $maxMegapixels = (int) config('images.max_megapixels', 25);
        $tileMaxEdge = (int) config('images.tierlist_tile_edge', 240);
        $webpQuality = (int) config('images.tierlist_webp_quality', 78);

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages([
                $errorKey => 'Invalid or unreadable tier list image file.',
            ]);
        }

        $info = @getimagesize($realPath);
        if ($info === false) {
            throw ValidationException::withMessages([
                $errorKey => 'Invalid or unsupported tier list image file.',
            ]);
        }

        [$width, $height, $imageType] = $info;
        if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $width <= 0
            || $height <= 0
        ) {
            throw ValidationException::withMessages([
                $errorKey => 'Tier list images must be JPEG, PNG, or WebP.',
            ]);
        }

        if (($width * $height) > ($maxMegapixels * 1_000_000)) {
            throw ValidationException::withMessages([
                $errorKey => "Tier list image exceeds {$maxMegapixels} megapixels.",
            ]);
        }

        $src = $this->decodeImage($realPath, $imageType, $errorKey);

        try {
            if ($imageType === IMAGETYPE_JPEG) {
                $src = $this->applyExifOrientation($src, $realPath);
            }

            if (! imageistruecolor($src)) {
                imagepalettetotruecolor($src);
            }

            [$bytes, $outW, $outH] = $this->scaleAndEncodeWebp($src, $tileMaxEdge, $webpQuality);
            $path = $directory.'/'.now()->format('Y/m').'/'.Str::random(32).'.webp';

            if (! Storage::disk($disk)->put($path, $bytes)) {
                throw new \RuntimeException('Failed to write tier list tile image.');
            }

            return [
                'path' => $path,
                'width' => $outW,
                'height' => $outH,
            ];
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable) {
            throw ValidationException::withMessages([
                $errorKey => 'Failed to process tier list image. Please try again.',
            ]);
        } finally {
            unset($src);
        }
    }

    /**
     * Copy an existing tile file to a new independent path for remixes.
     *
     * @return array{path: string, width: ?int, height: ?int}|null
     */
    public function copyTile(string $sourcePath, ?int $width = null, ?int $height = null): ?array
    {
        $diskName = (string) config('images.disk', 'public');
        $disk = Storage::disk($diskName);

        if ($sourcePath === '' || ! $disk->exists($sourcePath)) {
            return null;
        }

        $directory = trim((string) config('images.tierlist_directory', 'tierlists'), '/');
        $newPath = $directory.'/'.now()->format('Y/m').'/'.Str::random(32).'.webp';

        if (! $disk->copy($sourcePath, $newPath)) {
            return null;
        }

        return [
            'path' => $newPath,
            'width' => $width,
            'height' => $height,
        ];
    }

    /**
     * @param  array<int, string>  $paths
     */
    public function cleanupPaths(array $paths): void
    {
        if ($paths !== []) {
            Storage::disk((string) config('images.disk', 'public'))->delete($paths);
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
                $errorKey => 'Could not decode tier list image file.',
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
                throw new \RuntimeException('Failed to encode WebP tier list tile.');
            }

            return [$bytes, $targetW, $targetH];
        } finally {
            if ($canvas !== $source) {
                unset($canvas);
            }
        }
    }
}
