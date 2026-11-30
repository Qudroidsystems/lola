<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * One place for every image upload (products, categories, profile photos).
 *
 * - Files are written to the "public" disk, whose folder is public/storage —
 *   the folder the website actually serves — so uploads show up immediately
 *   with no "php artisan storage:link" needed (XAMPP and cPanel alike).
 * - Big phone photos are turned upright and scaled down so pages stay fast.
 * - File names are random and safe (no spaces or odd characters).
 */
class Uploads
{
    public const IMAGE_MIMES = 'jpg,jpeg,png,gif,webp';

    /** Longest side, in pixels, that we keep. */
    public const MAX_SIDE = 1600;

    /**
     * Save an uploaded image. Returns the path on the public disk (e.g. "uploads/ab12.jpg"), or null.
     */
    public static function image(?UploadedFile $file, string $folder = 'uploads', int $maxSide = self::MAX_SIDE): ?string
    {
        if (!$file || !$file->isValid()) {
            return null;
        }

        $ext = strtolower($file->guessExtension() ?: $file->getClientOriginalExtension() ?: 'jpg');
        $ext = $ext === 'jpeg' ? 'jpg' : $ext;
        $name = date('Ymd') . '-' . Str::lower(Str::random(16)) . '.' . $ext;
        $disk = Storage::disk('public');
        $path = trim($folder, '/') . '/' . $name;

        $optimised = self::optimise($file, $ext, $maxSide);
        if ($optimised !== null) {
            $disk->put($path, $optimised);
        } else {
            $disk->putFileAs(trim($folder, '/'), $file, $name);
        }

        if (!$disk->exists($path)) {
            throw new \RuntimeException('The file could not be saved. Please check that the public/storage folder is writable.');
        }

        return $path;
    }

    /** Public URL for a stored path ("uploads/x.jpg", "storage/uploads/x.jpg", a full URL…). */
    public static function url(?string $path): ?string
    {
        if (!$path) {
            return null;
        }
        if (preg_match('#^(https?:)?//#', $path) || str_starts_with($path, 'data:')) {
            return $path;
        }
        $path = ltrim($path, '/');
        // Files that live directly under public/ (e.g. "uploads/product_default.jpg") are used as-is.
        if (!str_starts_with($path, 'storage/') && is_file(public_path($path))) {
            return asset($path);
        }
        if (!str_starts_with($path, 'storage/')) {
            $path = 'storage/' . $path;
        }
        return asset(str_replace(' ', '%20', $path));
    }

    /** Delete a stored file (accepts paths with or without the "storage/" prefix). */
    public static function delete(?string $path): void
    {
        if (!$path || preg_match('#^(https?:)?//#', $path)) {
            return;
        }
        $relative = preg_replace('#^/?storage/#', '', $path);
        if (in_array(basename($relative), ['product_default.jpg', 'category_default.jpg', 'user_avatar.jpg', 'user_default.jpeg', 'unnamed.png'], true)) {
            return;
        }
        try {
            Storage::disk('public')->delete($relative);
            @unlink(storage_path('app/public/' . $relative)); // copy from the old storage location, if any
        } catch (\Throwable $e) {
            Log::warning('Could not delete upload ' . $path . ': ' . $e->getMessage());
        }
    }

    /** Friendly validation messages for an image field (use "images.*" for multi-uploads). */
    public static function messages(string ...$fields): array
    {
        $max = self::maxLabel();
        $out = [];
        foreach ($fields as $f) {
            $out["$f.uploaded"] = "A photo didn't finish uploading — it's probably larger than $max. Please choose a smaller photo.";
            $out["$f.image"]    = 'Please choose a photo (JPG, PNG, WebP or GIF). iPhone HEIC photos need converting first — or set Camera → Formats → Most Compatible.';
            $out["$f.mimes"]    = $out["$f.image"];
            $out["$f.max"]      = "Each photo must be $max or smaller.";
            $out["$f.required"] = 'Please choose a photo.';
        }
        return $out;
    }

    /** Largest upload PHP will accept, in kilobytes (for validation rules and messages). */
    public static function maxKilobytes(int $cap = 10240): int
    {
        $limit = min(self::iniBytes('upload_max_filesize') ?: PHP_INT_MAX, self::iniBytes('post_max_size') ?: PHP_INT_MAX);
        $limit = $limit === PHP_INT_MAX ? 0 : $limit;
        return $limit > 0 ? (int) min($cap, floor($limit / 1024)) : $cap;
    }

    /** Largest whole form PHP will accept, in bytes (0 = unknown). */
    public static function postMaxBytes(): int
    {
        return self::iniBytes('post_max_size');
    }

    public static function maxLabel(int $cap = 10240): string
    {
        $kb = self::maxKilobytes($cap);
        return $kb >= 1024 ? round($kb / 1024, 1) . ' MB' : $kb . ' KB';
    }

    private static function iniBytes(string $key): int
    {
        $v = trim((string) ini_get($key));
        if ($v === '' || $v === '-1') {
            return 0;
        }
        $n = (float) $v;
        return (int) match (strtolower(substr($v, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /**
     * Rotate per the camera's EXIF data and shrink oversized images. Returns the
     * new file contents, or null to keep the original (GIFs, missing GD, errors).
     */
    private static function optimise(UploadedFile $file, string $ext, int $maxSide): ?string
    {
        if (!in_array($ext, ['jpg', 'png', 'webp'], true) || !extension_loaded('gd')) {
            return null;
        }
        try {
            $size = @getimagesize($file->getRealPath());
            if (!$size) {
                return null;
            }
            [$w, $h] = $size;
            $needsResize = max($w, $h) > $maxSide;
            $needsRotate = $ext === 'jpg' && function_exists('exif_read_data')
                && (int) (@exif_read_data($file->getRealPath())['Orientation'] ?? 1) > 1;
            if (!$needsResize && !$needsRotate) {
                return null;
            }

            // Big photos need room in memory while being resized.
            @ini_set('memory_limit', '512M');

            $img = \Intervention\Image\Facades\Image::make($file->getRealPath());
            if ($needsRotate) {
                $img->orientate();
            }
            if ($needsResize) {
                $img->resize($maxSide, $maxSide, function ($c) {
                    $c->aspectRatio();
                    $c->upsize();
                });
            }
            $out = (string) $img->encode($ext === 'jpg' ? 'jpg' : $ext, 85);
            $img->destroy();
            return $out !== '' ? $out : null;
        } catch (\Throwable $e) {
            Log::info('Image optimise skipped: ' . $e->getMessage());
            return null;
        }
    }
}
