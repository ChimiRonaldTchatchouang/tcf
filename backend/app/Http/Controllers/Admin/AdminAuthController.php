<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureAdmin;
use App\Models\User;
use App\Services\Admin\Audit;
use App\Services\Otp\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Connexion renforcée : après le mot de passe, un code à 6 chiffres envoyé par e-mail ouvre l'espace admin. */
class AdminAuthController extends Controller
{
    /** GET /admin/session : le front sait s'il doit demander le code. */
    public function session(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'admin' => $user->isAdmin() && ! $user->isSuspended(),
            'verified' => $user->isAdmin() && EnsureAdmin::verified($request),
            'first_name' => $user->first_name,
            'email' => $user->email,
            'verify_ttl_minutes' => (int) config('cap7.admin.verify_ttl_minutes'),
        ]);
    }

    /** POST /admin/auth/code */
    public function code(Request $request, OtpService $otp): JsonResponse
    {
        $user = $this->admin($request);
        $code = $otp->issue($user->email, $user->locale ?: 'fr', 'admin');

        return response()->json([
            'sent_to' => $user->email,
            // Même règle que l'inscription : visible seulement hors production et sans envoi réel.
            'debug_code' => config('cap7.otp.expose_code') && config('mail.default') === 'log' ? $code : null,
        ], 202);
    }

    /** POST /admin/auth/verify */
    public function verify(Request $request, OtpService $otp, Audit $audit): JsonResponse
    {
        $user = $this->admin($request);
        $data = $request->validate(['code' => ['required', 'digits:6']]);
        if (! $otp->verify($user->email, $data['code'], 'admin')) {
            throw ValidationException::withMessages(['code' => __('auth.otp_invalid')]);
        }
        $request->session()->regenerate();
        $request->session()->put(EnsureAdmin::SESSION_KEY, now()->getTimestamp());
        $audit->log('admin.verified');

        return response()->json(['verified' => true]);
    }

    /** POST /admin/auth/lock : referme l'espace admin sans déconnecter le compte. */
    public function lock(Request $request): JsonResponse
    {
        $request->session()->forget(EnsureAdmin::SESSION_KEY);

        return response()->json(null, 204);
    }

    private function admin(Request $request): User
    {
        $user = $request->user();
        abort_unless($user->isAdmin() && ! $user->isSuspended() && $user->email, 403, __('admin.forbidden'));

        return $user;
    }
}
