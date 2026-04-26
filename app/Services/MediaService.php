<?php

namespace App\Services;

use Illuminate\Support\Facades\Storage;

/**
 * Media-fájl törlés segéd — csak a saját public disk-en lévő URL-ek esetén.
 */
class MediaService
{
    // Public storage-relatív útvonal kinyerése egy media URL-ből; külső URL-re null-t ad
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

    // Lokális tárhelyen lévő fájl törlése URL alapján — observerek best-effort takarítójához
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
