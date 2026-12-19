<?php

namespace App\Support;

/** Feuille de style du site public : nom versionné lu dans le manifest de Vite (public/app/manifest.json). */
class SiteAssets
{
    public static function css(): ?string
    {
        static $href = false;
        if ($href !== false) {
            return $href;
        }
        $manifest = public_path('app/manifest.json');
        $entry = is_file($manifest) ? (json_decode((string) file_get_contents($manifest), true)['src/styles/site.css'] ?? null) : null;

        return $href = $entry ? '/app/'.$entry['file'] : null;
    }
}
