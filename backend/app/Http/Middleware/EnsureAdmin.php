<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Espace admin : compte au rôle admin, actif, et code e-mail vérifié pendant cette session depuis moins
 * de cap7.admin.verify_ttl_minutes. Le reste du temps : 403 avec la raison, pour que le front sache quoi afficher.
 */
class EnsureAdmin
{
    public const SESSION_KEY = 'admin_verified_at';

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if (! $user || ! $user->isAdmin() || $user->isSuspended()) {
            return response()->json(['message' => __('admin.forbidden'), 'reason' => 'not_admin'], 403);
        }
        if (! self::verified($request)) {
            return response()->json(['message' => __('admin.verify_required'), 'reason' => 'verify'], 403);
        }

        return $next($request);
    }

    public static function verified(Request $request): bool
    {
        $at = (int) $request->session()->get(self::SESSION_KEY, 0);

        return $at > 0 && $at >= now()->subMinutes((int) config('cap7.admin.verify_ttl_minutes'))->getTimestamp();
    }
}
