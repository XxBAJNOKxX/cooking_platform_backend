<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Media-fájl törlés segéd — csak a saját public disk-en lévő URL-ek esetén.
 */
class MediaService
{
    /**
     * Extract the storage-relative path from a media URL, if it points to
     * our own public disk. External URLs (e.g. seeded image CDNs) return null
     * so we never try to delete something we do not own.
     */
    public function pathFromUrl(?string $url): ?string
    {
        if (!$url) {
            return null;
        }

        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || $path === '') {
            return null;
        }

        $marker = '/storage/';
        $pos = strpos($path, $marker);
        if ($pos === false) {
            return null;
        }

        $relative = ltrim(substr($path, $pos + strlen($marker)), '/');
        return $relative !== '' ? $relative : null;
    }

    /**
     * Delete the file on the public disk if the URL resolves to a local path.
     * Missing files are ignored silently; this method is meant for best-effort
     * cleanup from model observers.
     */
    public function deleteIfLocal(?string $url): void
    {
        $path = $this->pathFromUrl($url);
        if ($path === null) {
            return;
        }

        $disk = Storage::disk('public');
        if ($disk->exists($path)) {
            $disk->delete($path);
        }
    }
}
