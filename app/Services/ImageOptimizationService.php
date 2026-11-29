<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class ImageOptimizationService
{
    /**
     * Optimize, resize proportionally, and store an uploaded image as WebP on the public disk.
     * Falls back to storing the original file when GD/WebP is unavailable or decoding fails.
     */
    public function storeAsWebp(
        UploadedFile $file,
        string $directory,
        int $maxWidth = 1440,
        int $maxHeight = 1440,
        int $quality = 82
    ): string {
        $directory = trim($directory, '/');

        if (! $this->canProcessWebp()) {
            return $file->store($directory, 'public');
        }

        try {
            $realPath = $file->getRealPath();
            if (! $realPath || ! is_readable($realPath)) {
                return $file->store($directory, 'public');
            }

            $rawBytes = file_get_contents($realPath);
            if ($rawBytes === false) {
                return $file->store($directory, 'public');
            }

            $source = @imagecreatefromstring($rawBytes);
            if (! $source) {
                return $file->store($directory, 'public');
            }

            $source = $this->applyExifOrientation($source, $realPath, $file->getMimeType() ?? '');

            $origWidth = imagesx($source);
            $origHeight = imagesy($source);

            if ($origWidth <= 0 || $origHeight <= 0) {
                unset($source);

                return $file->store($directory, 'public');
            }

            // Skip re-encoding if already a compact WebP within target dimensions
            $isAlreadyWebp = strtolower((string) $file->getMimeType()) === 'image/webp';
            if (
                $isAlreadyWebp &&
                $origWidth <= $maxWidth &&
                $origHeight <= $maxHeight &&
                ($file->getSize() ?: 0) <= 350 * 1024
            ) {
                unset($source);

                return $file->store($directory, 'public');
            }

            $scale = min(1.0, $maxWidth / $origWidth, $maxHeight / $origHeight);
            $targetWidth = max(1, (int) round($origWidth * $scale));
            $targetHeight = max(1, (int) round($origHeight * $scale));

            if (function_exists('imagepalettetotruecolor')) {
                imagepalettetotruecolor($source);
            }

            $canvas = imagecreatetruecolor($targetWidth, $targetHeight);
            if (! $canvas) {
                unset($source);

                return $file->store($directory, 'public');
            }

            imagealphablending($canvas, false);
            imagesavealpha($canvas, true);
            $transparent = imagecolorallocatealpha($canvas, 0, 0, 0, 127);
            imagefill($canvas, 0, 0, $transparent);

            imagecopyresampled(
                $canvas,
                $source,
                0,
                0,
                0,
                0,
                $targetWidth,
                $targetHeight,
                $origWidth,
                $origHeight
            );

            ob_start();
            $encoded = imagewebp($canvas, null, $quality);
            $webpBytes = ob_get_clean();

            unset($source, $canvas);

            if (! $encoded || ! is_string($webpBytes) || $webpBytes === '') {
                return $file->store($directory, 'public');
            }

            $targetPath = "{$directory}/".Str::random(40).'.webp';
            Storage::disk('public')->put($targetPath, $webpBytes);

            return $targetPath;
        } catch (Throwable) {
            return $file->store($directory, 'public');
        }
    }

    /**
     * Determine whether PHP GD with WebP encoding support is available.
     */
    private function canProcessWebp(): bool
    {
        return extension_loaded('gd')
            && function_exists('imagecreatefromstring')
            && function_exists('imagewebp');
    }

    /**
     * Rotate JPEG GD resources based on EXIF orientation when available.
     */
    private function applyExifOrientation(\GdImage $image, string $path, string $mimeType): \GdImage
    {
        if (! function_exists('exif_read_data') || ! in_array(strtolower($mimeType), ['image/jpeg', 'image/jpg'], true)) {
            return $image;
        }

        $exif = @exif_read_data($path);
        $orientation = $exif['Orientation'] ?? null;

        return match ($orientation) {
            3 => imagerotate($image, 180, 0) ?: $image,
            6 => imagerotate($image, -90, 0) ?: $image,
            8 => imagerotate($image, 90, 0) ?: $image,
            default => $image,
        };
    }
}
