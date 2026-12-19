<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Langue des messages de l'API : celle du compte, sinon celle demandée par le navigateur. */
class SetLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        $locale = $request->user()?->locale ?? $request->getPreferredLanguage(['fr', 'en']) ?? 'fr';
        app()->setLocale($locale);

        return $next($request);
    }
}
