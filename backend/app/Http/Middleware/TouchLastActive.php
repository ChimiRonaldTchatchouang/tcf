<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/** Ferme la session d'un compte suspendu ; note la dernière activité (au plus une écriture toutes les 10 minutes) : base des relances. */
class TouchLastActive
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user?->isSuspended()) {
            // Compte suspendu par un admin : la session en cours est fermée tout de suite.
            Auth::guard('web')->logout();
            $request->session()->invalidate();

            return response()->json(['message' => __('auth.suspended'), 'reason' => 'suspended'], 403);
        }
        if ($user && (! $user->last_active_at || $user->last_active_at->lt(now()->subMinutes(10)))) {
            $user->forceFill(['last_active_at' => now()])->saveQuietly();
        }

        return $next($request);
    }
}
