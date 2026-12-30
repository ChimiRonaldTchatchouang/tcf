<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PlanMail;
use App\Models\User;
use App\Services\Account\AccountService;
use App\Services\Diagnostic\DiagnosticAssessment;
use App\Services\Otp\OtpService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** POST /auth/otp : envoie un code par e-mail (60 s entre deux envois, 3 par heure et par adresse). */
    public function otp(Request $request, OtpService $otp): JsonResponse
    {
        $email = $this->email($request);

        $wait = 'otp-wait:'.$email;
        $hour = 'otp-hour:'.$email;
        if (RateLimiter::tooManyAttempts($hour, (int) config('cap7.otp.max_per_hour'))) {
            throw ValidationException::withMessages(['email' => __('auth.otp_too_many')])->status(429);
        }
        if (RateLimiter::tooManyAttempts($wait, 1)) {
            throw ValidationException::withMessages([
                'email' => __('auth.otp_wait', ['seconds' => RateLimiter::availableIn($wait)]),
            ])->status(429);
        }
        RateLimiter::hit($wait, (int) config('cap7.otp.resend_after_seconds'));
        RateLimiter::hit($hour, 3600);

        $code = $otp->issue($email, app()->getLocale());

        return response()->json([
            'email' => $email,
            'exists' => User::query()->where('email', $email)->exists(),
            'resend_after' => (int) config('cap7.otp.resend_after_seconds'),
            // Hors production et sans envoi réel (MAIL_MAILER=log) : permet de tester l'inscription.
            'debug_code' => config('cap7.otp.expose_code') && config('mail.default') === 'log' ? $code : null,
        ], 202);
    }

    /** POST /auth/register : code + mot de passe + prénom + objectif + diagnostic local. */
    public function register(Request $request, OtpService $otp, AccountService $accounts): JsonResponse
    {
        $data = $request->validate([
            'email' => ['required', 'string', 'email', 'max:190'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', Password::min(8)],
            'first_name' => ['required', 'string', 'max:60'],
            'locale' => ['nullable', 'in:fr,en'],
            // Objectif facultatif : l'inscription se fait d'abord, le test de niveau ensuite depuis l'app.
            'profile' => ['nullable', 'array'],
            'profile.exam_date' => ['required_with:profile', 'date', 'after:today', 'before:+2 years'],
            'profile.target_nclc' => ['required_with:profile', 'integer', 'between:4,10'],
            'profile.minutes_per_day' => ['required_with:profile', 'in:10,20,30'],
            'diagnostic' => ['nullable', 'array'],
            'diagnostic.writing' => ['nullable', 'string', 'max:5000'],
            ...($request->filled('diagnostic') ? DiagnosticAssessment::rules('diagnostic.') : []),
        ]);

        $email = $this->email($request);
        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => __('auth.email_taken')]);
        }
        if (! $otp->verify($email, $data['code'])) {
            throw ValidationException::withMessages(['code' => __('auth.otp_invalid')]);
        }

        $user = $accounts->register($data, $email);
        // Bienvenue (et programme, NCLC estimés, liens d'agenda s'il y a un objectif) : par la file (cron).
        Mail::to($user->email)->locale($user->locale)->queue(new PlanMail($user));
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return response()->json(['user' => MeController::present($user)], 201);
    }

    /** POST /auth/login */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate(['password' => ['required', 'string']]);
        $email = $this->email($request);

        if (! Auth::attempt(['email' => $email, 'password' => $data['password']], remember: true)) {
            throw ValidationException::withMessages(['email' => __('auth.failed')]);
        }
        if ($request->user()->isSuspended()) {
            Auth::guard('web')->logout();
            throw ValidationException::withMessages(['email' => __('auth.suspended')])->status(403);
        }
        $request->session()->regenerate();

        return response()->json(['user' => MeController::present($request->user())]);
    }

    /** POST /auth/logout */
    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json(null, 204);
    }

    /** Adresse validée et normalisée (minuscules, sans espaces) : une seule forme par compte. */
    private function email(Request $request): string
    {
        $request->validate(['email' => ['required', 'string', 'email:rfc', 'max:190']]);

        return mb_strtolower(trim((string) $request->input('email')));
    }
}
