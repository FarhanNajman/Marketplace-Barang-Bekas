<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class MediaStorageService
{
    public static function diskName(): string
    {
        return (string) config('filesystems.media_disk', 'public');
    }

    public static function resolveUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        $cleanPath = ltrim($path, '/');
        $disk = self::diskName();

        if ($disk === 'public') {
            return asset('storage/' . $cleanPath);
        }

        return Storage::disk($disk)->url($cleanPath);
    }

    /**
     * Kompres dan ubah ukuran gambar secara otomatis (maksimal dimensi & format WebP)
     * sebelum disimpan ke disk aktif (public lokal atau Cloudflare R2 / S3).
     */
    public function storeCompressedImage(
        UploadedFile $file,
        string $directory,
        int $maxDimension = 1280,
        int $quality = 80
    ): string {
        $disk = self::diskName();
        $mime = (string) $file->getMimeType();

        // Pertahankan GIF asli agar animasi tidak hilang
        if ($mime === 'image/gif' || ! extension_loaded('gd')) {
            return (string) $file->store($directory, $disk);
        }

        try {
            $realPath = $file->getRealPath();
            if (! $realPath || ! is_file($realPath)) {
                return (string) $file->store($directory, $disk);
            }

            $rawBytes = @file_get_contents($realPath);
            if ($rawBytes === false) {
                return (string) $file->store($directory, $disk);
            }

            $sourceImage = @imagecreatefromstring($rawBytes);
            if (! $sourceImage) {
                return (string) $file->store($directory, $disk);
            }

            // Perbaiki orientasi EXIF pada foto kamera HP (JPEG)
            if ($mime === 'image/jpeg' && function_exists('exif_read_data')) {
                $exif = @exif_read_data($realPath);
                $orientation = isset($exif['Orientation']) ? (int) $exif['Orientation'] : 1;
                if ($orientation === 3) {
                    $sourceImage = imagerotate($sourceImage, 180, 0);
                } elseif ($orientation === 6) {
                    $sourceImage = imagerotate($sourceImage, -90, 0);
                } elseif ($orientation === 8) {
                    $sourceImage = imagerotate($sourceImage, 90, 0);
                }
            }

            $origWidth = imagesx($sourceImage);
            $origHeight = imagesy($sourceImage);

            if ($origWidth <= 0 || $origHeight <= 0) {
                imagedestroy($sourceImage);

                return (string) $file->store($directory, $disk);
            }

            $targetWidth = $origWidth;
            $targetHeight = $origHeight;

            if ($origWidth > $maxDimension || $origHeight > $maxDimension) {
                $ratio = min($maxDimension / $origWidth, $maxDimension / $origHeight);
                $targetWidth = max(1, (int) round($origWidth * $ratio));
                $targetHeight = max(1, (int) round($origHeight * $ratio));
            }

            $outputImage = imagecreatetruecolor($targetWidth, $targetHeight);
            imagealphablending($outputImage, false);
            imagesavealpha($outputImage, true);
            $transparent = imagecolorallocatealpha($outputImage, 0, 0, 0, 127);
            imagefilledrectangle($outputImage, 0, 0, $targetWidth, $targetHeight, $transparent);

            imagecopyresampled(
                $outputImage,
                $sourceImage,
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
            $extension = 'webp';
            $encoded = function_exists('imagewebp')
                ? imagewebp($outputImage, null, $quality)
                : false;

            if (! $encoded) {
                $extension = 'jpg';
                $encoded = imagejpeg($outputImage, null, $quality);
            }
            $binaryOutput = ob_get_clean();

            imagedestroy($sourceImage);
            imagedestroy($outputImage);

            if (! $encoded || $binaryOutput === false || $binaryOutput === '') {
                return (string) $file->store($directory, $disk);
            }

            $relativePath = trim($directory, '/') . '/' . Str::uuid() . '.' . $extension;
            Storage::disk($disk)->put($relativePath, $binaryOutput);

            return $relativePath;
        } catch (Throwable) {
            return (string) $file->store($directory, $disk);
        }
    }

    public function storeVideo(UploadedFile $file, string $directory): string
    {
        return (string) $file->store($directory, self::diskName());
    }

    public function delete(?string $path): void
    {
        if (empty($path) || str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, 'images/')) {
            return;
        }

        $cleanPath = ltrim($path, '/');
        $activeDisk = self::diskName();

        Storage::disk($activeDisk)->delete($cleanPath);
        if ($activeDisk !== 'public') {
            Storage::disk('public')->delete($cleanPath);
        }
    }
}
