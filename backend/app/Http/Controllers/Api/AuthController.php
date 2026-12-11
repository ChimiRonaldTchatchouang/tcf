<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Account\AccountService;
use App\Services\Diagnostic\DiagnosticAssessment;
use App\Services\Otp\OtpService;
use App\Services\Otp\PhoneNumber;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    /** POST /auth/otp : envoie un code (60 s entre deux envois, 3 par heure et par numéro). */
    public function otp(Request $request, OtpService $otp): JsonResponse
    {
        $request->validate(['phone' => ['required', 'string', 'max:32']]);
        $phone = $this->phone($request->input('phone'));

        $wait = 'otp-wait:'.$phone;
        $hour = 'otp-hour:'.$phone;
        if (RateLimiter::tooManyAttempts($hour, (int) config('cap7.otp.max_per_hour'))) {
            throw ValidationException::withMessages(['phone' => __('auth.otp_too_many')])->status(429);
        }
        if (RateLimiter::tooManyAttempts($wait, 1)) {
            throw ValidationException::withMessages([
                'phone' => __('auth.otp_wait', ['seconds' => RateLimiter::availableIn($wait)]),
            ])->status(429);
        }
        RateLimiter::hit($wait, (int) config('cap7.otp.resend_after_seconds'));
        RateLimiter::hit($hour, 3600);

        $code = $otp->issue($phone, app()->getLocale());

        return response()->json([
            'phone' => $phone,
            'exists' => User::query()->where('phone', $phone)->exists(),
            'resend_after' => (int) config('cap7.otp.resend_after_seconds'),
            // Staging seulement : permet de tester sans fournisseur SMS.
            'debug_code' => config('cap7.otp.expose_code') ? $code : null,
        ], 202);
    }

    /** POST /auth/register : code + mot de passe + prénom + objectif + diagnostic local. */
    public function register(Request $request, OtpService $otp, AccountService $accounts): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'code' => ['required', 'digits:6'],
            'password' => ['required', 'string', Password::min(8)],
            'first_name' => ['required', 'string', 'max:60'],
            'locale' => ['nullable', 'in:fr,en'],
            'profile.exam_date' => ['required', 'date', 'after:today', 'before:+2 years'],
            'profile.target_nclc' => ['required', 'integer', 'between:4,10'],
            'profile.minutes_per_day' => ['required', 'in:10,20,30'],
            'diagnostic' => ['nullable', 'array'],
            'diagnostic.writing' => ['nullable', 'string', 'max:5000'],
            ...($request->filled('diagnostic') ? DiagnosticAssessment::rules('diagnostic.') : []),
        ]);

        $phone = $this->phone($data['phone']);
        if (User::query()->where('phone', $phone)->exists()) {
            throw ValidationException::withMessages(['phone' => __('auth.phone_taken')]);
        }
        if (! $otp->verify($phone, $data['code'])) {
            throw ValidationException::withMessages(['code' => __('auth.otp_invalid')]);
        }

        $user = $accounts->register($data, $phone);
        Auth::login($user, remember: true);
        $request->session()->regenerate();

        return response()->json(['user' => MeController::present($user)], 201);
    }

    /** POST /auth/login */
    public function login(Request $request): JsonResponse
    {
        $data = $request->validate([
            'phone' => ['required', 'string', 'max:32'],
            'password' => ['required', 'string'],
        ]);
        $phone = $this->phone($data['phone']);

        if (! Auth::attempt(['phone' => $phone, 'password' => $data['password']], remember: true)) {
            throw ValidationException::withMessages(['phone' => __('auth.failed')]);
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

    private function phone(string $raw): string
    {
        $phone = PhoneNumber::normalize($raw);
        if (! $phone) {
            throw ValidationException::withMessages(['phone' => __('auth.phone_invalid')]);
        }

        return $phone;
    }
}
