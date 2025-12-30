<?php

namespace App\Services;

use BadMethodCallException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;
use RuntimeException;

class ImageService
{
    /**
     * Max file size in kilobytes.
     */
    protected int $maxFileSizeKb;

    /**
     * Allowed MIME types (e.g. image/jpeg, image/png).
     *
     * @var string[]
     */
    protected array $allowedMimeTypes;

    /**
     * Filesystem disk name (e.g. public, s3).
     */
    protected string $disk;

    public function __construct()
    {
        // 8192KB = 8MB default
        $this->maxFileSizeKb = (int) config('image.max_size_kb', 8192);

        $this->allowedMimeTypes = config('image.allowed_types', [
            'image/jpeg',
            'image/png',
            'image/gif',
            'image/webp',
        ]);

        $this->disk = config('image.disk', 'public');
    }

    /**
     * Upload and store a single image.
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function uploadImage(UploadedFile $file, string $directory = 'images'): string
    {
        $this->validateImage($file);

        $filename = $this->generateFilename($file);

        $path = $file->storeAs($directory, $filename, $this->disk);

        if (!$path) {
            throw new RuntimeException('Failed to upload image');
        }

        return $path;
    }

    /**
     * Upload multiple images.
     *
     * @param UploadedFile[] $files
     * @return string[] Stored paths
     */
    public function uploadImages(array $files, string $directory = 'images'): array
    {
        $paths = [];

        foreach ($files as $file) {
            if ($file instanceof UploadedFile) {
                $paths[] = $this->uploadImage($file, $directory);
            }
        }

        return $paths;
    }

    /**
     * Delete a single image.
     */
    public function deleteImage(?string $path): bool
    {
        if (empty($path)) {
            return true;
        }

        return Storage::disk($this->disk)->delete($path);
    }

    /**
     * Delete multiple images.
     *
     * @param string[] $paths
     */
    public function deleteImages(array $paths): bool
    {
        // Remove empty/null paths
        $paths = array_values(array_filter($paths));

        if (empty($paths)) {
            return true;
        }

        return Storage::disk($this->disk)->delete($paths);
    }

    /**
     * Replace an existing image with a new one.
     *
     * @throws InvalidArgumentException
     * @throws RuntimeException
     */
    public function replaceImage(UploadedFile $newFile, ?string $oldPath, string $directory = 'images'): string
    {
        // Upload new image first
        $newPath = $this->uploadImage($newFile, $directory);

        // Delete old image if it exists
        if (!empty($oldPath)) {
            $this->deleteImage($oldPath);
        }

        return $newPath;
    }

    /**
     * Get full URL for an image path.
     *
     * Returns null if URL can't be generated for the current disk.
     */
    public function getImageUrl(?string $path): ?string
    {
        if (empty($path)) {
            return null;
        }

        // Return immediately if it's already a full URL
        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        try {

            $disk = Storage::disk($this->disk);

            // Prefer disk's url() implementation when available (public, s3, etc.)
            if (method_exists($disk, 'url')) {
                $url = $disk->url($path);

                // For local/public disks, ensure we check and replace the base URL
                if (in_array($this->disk, ['public', 'local'], true)) {
                    // Parse the URL returned by the driver
                    $parsed = parse_url($url);
                    
                    // If it has a host and it's localhost, or if we just want to force the request IP
                    // We extract just the path component e.g., /storage/images/foo.jpg
                    $pathOnly = $parsed['path'] ?? $url;

                    // Use request()->root() to match the API's base URL (handles IPs correctly)
                    $baseUrl = rtrim(request()->root(), '/');
                    return $baseUrl . '/' . ltrim($pathOnly, '/');
                }

                return $url;
            }

            // Fallback: construct full URL for local/public disks
            if (in_array($this->disk, ['public', 'local'], true)) {
                // Use request()->root() instead of config('app.url')
                $baseUrl = rtrim(request()->root(), '/');
                return $baseUrl . '/storage/' . ltrim($path, '/');
            }

            // Unknown disk without url() implementation
            return null;
        } catch (BadMethodCallException $e) {
            // Fallback for disks that don't support url()
            if (in_array($this->disk, ['public', 'local'], true)) {
                $baseUrl = rtrim(request()->root(), '/');
                return $baseUrl . '/storage/' . ltrim($path, '/');
            }

            return null;
        }
    }

    /**
     * Get full URLs for multiple image paths.
     *
     * @param string[] $paths
     * @return string[] URLs (invalid ones filtered out)
     */
    public function getImageUrls(array $paths): array
    {
        $urls = array_map(function ($path) {
            return $this->getImageUrl($path);
        }, $paths);

        // Filter out nulls and reindex
        return array_values(array_filter($urls));
    }

    /**
     * Validate image file.
     *
     * @throws InvalidArgumentException
     */
    protected function validateImage(UploadedFile $file): void
    {
        // Check file size (bytes vs KB)
        $maxBytes = $this->maxFileSizeKb * 1024;

        if ($file->getSize() > $maxBytes) {
            throw new InvalidArgumentException(
                "Image size must be less than {$this->maxFileSizeKb}KB"
            );
        }

        // Check MIME type (server-detected)
        $mime = $file->getMimeType();

        if (!in_array($mime, $this->allowedMimeTypes, true)) {
            $allowed = implode(', ', $this->allowedMimeTypes);

            throw new InvalidArgumentException(
                "Invalid image type ({$mime}). Allowed: {$allowed}"
            );
        }

        // Additional security check
        if (!$file->isValid()) {
            throw new InvalidArgumentException('Invalid file upload');
        }
    }

    /**
     * Generate unique filename with extension preserved.
     */
    protected function generateFilename(UploadedFile $file): string
    {
        $extension = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'bin');
        $timestamp = now()->format('Y-m-d_H-i-s');
        $random = Str::random(8);

        return "{$timestamp}_{$random}.{$extension}";
    }
}
