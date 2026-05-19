<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class ImageOptimizationService
{
    private const QUALITY = 85;

    private const SIZES = [
        'thumbnail' => ['width' => 150, 'height' => 150, 'crop' => true],
        'medium'    => ['width' => 600, 'height' => null, 'crop' => false],
        'large'     => ['width' => 1200, 'height' => null, 'crop' => false],
    ];

    /**
     * Optimize an uploaded image: convert to WebP and generate multiple sizes.
     *
     * @param UploadedFile $file
     * @return array{original: string, thumbnail: string, medium: string, large: string}
     */
    public function optimize(UploadedFile $file): array
    {
        $source = $this->createImageResource($file->getPathname(), $file->getMimeType());

        if (!$source) {
            // Fallback: store original without optimization
            $path = $file->store('products', 'public');
            $url = '/storage/' . $path;
            return ['original' => $url, 'thumbnail' => $url, 'medium' => $url, 'large' => $url];
        }

        $baseName = uniqid('product_', true) . '_' . time();
        $results = [];

        // Store original as WebP
        $originalPath = 'products/' . $baseName . '.webp';
        $this->saveWebP($source, Storage::disk('public')->path($originalPath), imagesx($source), imagesy($source), false);
        $results['original'] = '/storage/' . $originalPath;

        // Generate optimized sizes
        foreach (self::SIZES as $sizeName => $config) {
            $path = 'products/optimized/' . $baseName . '_' . $sizeName . '.webp';
            $fullPath = Storage::disk('public')->path($path);

            // Ensure directory exists
            $dir = dirname($fullPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $this->saveWebP($source, $fullPath, $config['width'], $config['height'], $config['crop']);
            $results[$sizeName] = '/storage/' . $path;
        }

        imagedestroy($source);

        return $results;
    }

    /**
     * Optimize an existing image file from storage.
     *
     * @param string $imageUrl The /storage/... URL
     * @return array{thumbnail: string, medium: string, large: string}|null
     */
    public function optimizeExisting(string $imageUrl): ?array
    {
        $relativePath = str_replace('/storage/', '', $imageUrl);
        $fullPath = Storage::disk('public')->path($relativePath);

        if (!file_exists($fullPath)) {
            return null;
        }

        $mime = mime_content_type($fullPath);
        $source = $this->createImageResource($fullPath, $mime);

        if (!$source) {
            return null;
        }

        $baseName = pathinfo($relativePath, PATHINFO_FILENAME) . '_' . time();
        $results = [];

        foreach (self::SIZES as $sizeName => $config) {
            $path = 'products/optimized/' . $baseName . '_' . $sizeName . '.webp';
            $destPath = Storage::disk('public')->path($path);

            $dir = dirname($destPath);
            if (!is_dir($dir)) {
                mkdir($dir, 0755, true);
            }

            $this->saveWebP($source, $destPath, $config['width'], $config['height'], $config['crop']);
            $results[$sizeName] = '/storage/' . $path;
        }

        imagedestroy($source);

        return $results;
    }

    /**
     * Create a GD image resource from a file path.
     */
    private function createImageResource(string $path, ?string $mime): ?\GdImage
    {
        return match ($mime) {
            'image/jpeg', 'image/jpg' => @imagecreatefromjpeg($path),
            'image/png' => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            'image/gif' => @imagecreatefromgif($path),
            default => null,
        };
    }

    /**
     * Resize and save an image as WebP.
     */
    private function saveWebP(\GdImage $source, string $destPath, int $targetWidth, ?int $targetHeight, bool $crop): void
    {
        $srcW = imagesx($source);
        $srcH = imagesy($source);

        if ($crop && $targetHeight) {
            // Center-crop to exact dimensions
            $ratio = max($targetWidth / $srcW, $targetHeight / $srcH);
            $newW = (int) ceil($srcW * $ratio);
            $newH = (int) ceil($srcH * $ratio);
            $offsetX = (int) (($newW - $targetWidth) / 2);
            $offsetY = (int) (($newH - $targetHeight) / 2);

            $temp = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($temp, $source, 0, 0, 0, 0, $newW, $newH, $srcW, $srcH);

            $dest = imagecreatetruecolor($targetWidth, $targetHeight);
            imagecopy($dest, $temp, 0, 0, $offsetX, $offsetY, $targetWidth, $targetHeight);
            imagedestroy($temp);
        } else {
            // Preserve aspect ratio, fit within width
            if ($srcW <= $targetWidth) {
                // Image is already smaller than target
                $dest = $source;
                imagewebp($dest, $destPath, self::QUALITY);
                return;
            }

            $ratio = $targetWidth / $srcW;
            $newH = (int) round($srcH * $ratio);

            $dest = imagecreatetruecolor($targetWidth, $newH);

            // Preserve transparency
            imagealphablending($dest, false);
            imagesavealpha($dest, true);

            imagecopyresampled($dest, $source, 0, 0, 0, 0, $targetWidth, $newH, $srcW, $srcH);
        }

        imagewebp($dest, $destPath, self::QUALITY);

        if ($dest !== $source) {
            imagedestroy($dest);
        }
    }
}
