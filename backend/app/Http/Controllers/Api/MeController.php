<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Mail\PlanMail;
use App\Models\User;
use App\Services\Account\AccountService;
use App\Services\Diagnostic\DiagnosticAssessment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class MeController extends Controller
{
    /** @return array<string, mixed> */
    public static function present(User $user): array
    {
        $settings = $user->settings;

        return [
            'id' => $user->id,
            'first_name' => $user->first_name,
            'email' => $user->email,
            'locale' => $user->locale,
            'target_exam' => $user->target_exam,
            'target_nclc' => $user->target_nclc,
            'exam_date' => $user->exam_date?->toDateString(),
            'minutes_per_day' => $user->minutes_per_day,
            'study_time' => $user->study_time,
            'settings' => [
                'sounds' => $settings->sounds_enabled ?? true,
                'haptics' => $settings->haptics_enabled ?? true,
                'email_daily' => $settings->email_daily ?? true,
                'email_reminders' => $settings->email_reminders ?? true,
            ],
            'access' => $user->accessState(),
        ];
    }

    public function show(Request $request): JsonResponse
    {
        return response()->json(['user' => self::present($request->user())]);
    }

    /** PATCH /me : profil, objectif, réglages. Un changement de date ou d'objectif recalcule la feuille de route. */
    public function update(Request $request, AccountService $accounts): JsonResponse
    {
        $data = $request->validate([
            'first_name' => ['sometimes', 'string', 'max:60'],
            'locale' => ['sometimes', 'in:fr,en'],
            'exam_date' => ['sometimes', 'date', 'after:today', 'before:+2 years'],
            'target_nclc' => ['sometimes', 'integer', 'between:4,10'],
            'minutes_per_day' => ['sometimes', 'in:10,20,30'],
            'study_time' => ['sometimes', 'date_format:H:i'],
            'settings.sounds' => ['sometimes', 'boolean'],
            'settings.haptics' => ['sometimes', 'boolean'],
            'settings.email_daily' => ['sometimes', 'boolean'],
            'settings.email_reminders' => ['sometimes', 'boolean'],
        ]);

        $user = $request->user();
        $user->fill(collect($data)->except('settings')->all());
        $replan = $user->isDirty(['exam_date', 'target_nclc', 'minutes_per_day']);
        $user->save();

        if (isset($data['settings'])) {
            $user->settings()->updateOrCreate([], array_filter([
                'sounds_enabled' => $data['settings']['sounds'] ?? null,
                'haptics_enabled' => $data['settings']['haptics'] ?? null,
                'email_daily' => $data['settings']['email_daily'] ?? null,
                'email_reminders' => $data['settings']['email_reminders'] ?? null,
            ], fn ($v) => $v !== null));
        }
        if ($replan && $accounts->regeneratePlan($user) && $user->email) {
            // Le nouveau programme part aussi par e-mail, avec ses liens d'agenda.
            Mail::to($user->email)->locale($user->locale)->queue(new PlanMail($user->fresh(), welcome: false));
        }

        return response()->json(['user' => self::present($user->fresh())]);
    }

    /**
     * POST /me/diagnostic : test de niveau fait depuis l'app, après l'inscription.
     * Enregistre l'objectif, les NCLC estimés et la feuille de route, puis envoie le programme par e-mail.
     */
    public function diagnostic(Request $request, AccountService $accounts): JsonResponse
    {
        $data = $request->validate([
            'profile.exam_date' => ['required', 'date', 'after:today', 'before:+2 years'],
            'profile.target_nclc' => ['required', 'integer', 'between:4,10'],
            'profile.minutes_per_day' => ['required', 'in:10,20,30'],
            'diagnostic' => ['required', 'array'],
            'diagnostic.writing' => ['nullable', 'string', 'max:5000'],
            ...DiagnosticAssessment::rules('diagnostic.'),
        ]);

        $user = $accounts->applyDiagnostic($request->user(), $data['profile'], $data['diagnostic']);
        if ($user->email) {
            Mail::to($user->email)->locale($user->locale)->queue(new PlanMail($user, welcome: false));
        }

        return response()->json(['user' => self::present($user)]);
    }

    /** DELETE /me : suppression réelle du compte et de toutes ses données. */
    public function destroy(Request $request): JsonResponse
    {
        $user = $request->user();
        Auth::guard('web')->logout();
        $request->session()->invalidate();
        DB::transaction(fn () => $user->delete()); // les tables liées suivent (cascadeOnDelete)

        return response()->json(null, 204);
    }
}
