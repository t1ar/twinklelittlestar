<?php

namespace App\Services;

use GdImage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

class ProfileMediaService
{
    /**
     * @return array<int, string>
     */
    public static function imageRules(): array
    {
        $maxUploadKb = (int) config('images.profile_media_max_upload_kb', 2048);
        $allowedMimes = implode(',', config('images.allowed_mimes', ['jpeg', 'jpg', 'png', 'webp']));

        return ['nullable', 'file', 'image', "mimes:{$allowedMimes}", "max:{$maxUploadKb}"];
    }

    public function storeAvatar(UploadedFile $file, string $folder, ?string $oldPath = null, string $field = 'avatar'): string
    {
        $size = (int) config('images.avatar_size', 256);

        return $this->storeProcessed($file, 'avatars/'.trim($folder, '/'), $size, $size, true, $oldPath, $field);
    }

    public function storeBanner(UploadedFile $file, string $folder, ?string $oldPath = null, string $field = 'banner'): string
    {
        $width = (int) config('images.banner_width', 1200);
        $height = (int) config('images.banner_height', 300);

        return $this->storeProcessed($file, 'banners/'.trim($folder, '/'), $width, $height, false, $oldPath, $field);
    }

    public function delete(?string $path): void
    {
        if (! empty($path)) {
            Storage::disk((string) config('images.disk', 'public'))->delete($path);
        }
    }

    private function storeProcessed(
        UploadedFile $file,
        string $directory,
        int $maxWidth,
        int $maxHeight,
        bool $squareCrop,
        ?string $oldPath,
        string $field,
    ): string {
        $disk = (string) config('images.disk', 'public');
        $maxMegapixels = (int) config('images.profile_media_max_megapixels', 12);
        $webpQuality = (int) config('images.profile_media_webp_quality', 78);

        $realPath = $file->getRealPath();
        if ($realPath === false) {
            throw ValidationException::withMessages([
                $field => 'Invalid or unreadable image file.',
            ]);
        }

        $info = @getimagesize($realPath);
        if ($info === false) {
            throw ValidationException::withMessages([
                $field => 'Invalid or unsupported image file.',
            ]);
        }

        [$width, $height, $imageType] = $info;
        if (! in_array($imageType, [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)
            || $width <= 0
            || $height <= 0
        ) {
            throw ValidationException::withMessages([
                $field => 'Only JPEG, PNG, and WebP images are allowed.',
            ]);
        }

        if (($width * $height) > ($maxMegapixels * 1_000_000)) {
            throw ValidationException::withMessages([
                $field => "Image exceeds the maximum resolution of {$maxMegapixels} megapixels.",
            ]);
        }

        $src = $this->decodeImage($realPath, $imageType, $field);

        try {
            if ($imageType === IMAGETYPE_JPEG) {
                $src = $this->applyExifOrientation($src, $realPath);
            }

            if (! imageistruecolor($src)) {
                imagepalettetotruecolor($src);
            }

            $bytes = $squareCrop
                ? $this->cropAndEncodeSquareWebp($src, $maxWidth, $webpQuality)
                : $this->fitAndEncodeWebp($src, $maxWidth, $maxHeight, $webpQuality);

            $path = trim($directory, '/').'/'.Str::random(32).'.webp';

            if (! Storage::disk($disk)->put($path, $bytes)) {
                throw new \RuntimeException('Failed to write media file to storage.');
            }

            if (! empty($oldPath) && $oldPath !== $path) {
                Storage::disk($disk)->delete($oldPath);
            }

            return $path;
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable) {
            throw ValidationException::withMessages([
                $field => 'Failed to process uploaded image. Please try again.',
            ]);
        } finally {
            unset($src);
        }
    }

    private function decodeImage(string $realPath, int $imageType, string $field): GdImage
    {
        $image = match ($imageType) {
            IMAGETYPE_JPEG => @imagecreatefromjpeg($realPath),
            IMAGETYPE_PNG => @imagecreatefrompng($realPath),
            IMAGETYPE_WEBP => @imagecreatefromwebp($realPath),
            default => false,
        };

        if (! $image instanceof GdImage) {
            throw ValidationException::withMessages([
                $field => 'Could not decode image file.',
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

    private function cropAndEncodeSquareWebp(GdImage $source, int $maxSize, int $quality): string
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $side = min($srcW, $srcH);
        $srcX = (int) floor(($srcW - $side) / 2);
        $srcY = (int) floor(($srcH - $side) / 2);
        $targetSize = min($side, $maxSize);

        $canvas = imagecreatetruecolor($targetSize, $targetSize);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);
        imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $targetSize, $targetSize, $side, $side);

        try {
            return $this->encodeWebp($canvas, $quality);
        } finally {
            unset($canvas);
        }
    }

    private function fitAndEncodeWebp(GdImage $source, int $maxWidth, int $maxHeight, int $quality): string
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);
        $targetRatio = $maxWidth / $maxHeight;
        $srcRatio = $srcW / $srcH;

        if ($srcRatio > $targetRatio) {
            $cropH = $srcH;
            $cropW = max(1, (int) round($srcH * $targetRatio));
            $srcX = (int) floor(($srcW - $cropW) / 2);
            $srcY = 0;
        } else {
            $cropW = $srcW;
            $cropH = max(1, (int) round($srcW / $targetRatio));
            $srcX = 0;
            $srcY = (int) floor(($srcH - $cropH) / 2);
        }

        $scale = min(1.0, $maxWidth / $cropW, $maxHeight / $cropH);
        $targetW = max(1, (int) round($cropW * $scale));
        $targetH = max(1, (int) round($cropH * $scale));

        $canvas = imagecreatetruecolor($targetW, $targetH);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
        imagefill($canvas, 0, 0, $transparent);
        imagecopyresampled($canvas, $source, 0, 0, $srcX, $srcY, $targetW, $targetH, $cropW, $cropH);

        try {
            return $this->encodeWebp($canvas, $quality);
        } finally {
            unset($canvas);
        }
    }

    private function encodeWebp(GdImage $canvas, int $quality): string
    {
        ob_start();
        $ok = imagewebp($canvas, null, $quality);
        $bytes = ob_get_clean();

        if (! $ok || $bytes === false) {
            throw new \RuntimeException('Failed to encode WebP image.');
        }

        return $bytes;
    }
}
