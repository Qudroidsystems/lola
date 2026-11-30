<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;

/**
 * Safety net for images: the web server answers /storage/... directly when the
 * file is in public/storage. Only when it isn't do we get here, and we look in
 * the old upload location (storage/app/public) before giving up.
 */
class MediaController extends Controller
{
    public function legacy(string $path)
    {
        $path = ltrim(str_replace('\\', '/', $path), '/');
        abort_if($path === '' || str_contains($path, '..'), 404);

        foreach (['public', 'legacy_public'] as $disk) {
            $fs = Storage::disk($disk);
            if ($fs->exists($path)) {
                $full = $fs->path($path);
                $mime = $fs->mimeType($path) ?: 'application/octet-stream';
                abort_unless(str_starts_with($mime, 'image/') || $mime === 'application/pdf', 404);
                return response()->file($full, [
                    'Content-Type'  => $mime,
                    'Cache-Control' => 'public, max-age=2592000',
                ]);
            }
        }

        abort(404);
    }
}
