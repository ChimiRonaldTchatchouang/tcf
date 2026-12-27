<?php

namespace App\Support;

class ContentPath
{
    /** Dossier content/ : à côté de l'app en production (copié par le déploiement), à la racine du dépôt en local. */
    public static function root(): string
    {
        $configured = config('cap7.content_path');
        if ($configured) {
            return rtrim($configured, '/');
        }

        return is_dir(base_path('content')) ? base_path('content') : dirname(base_path()).'/content';
    }
}
