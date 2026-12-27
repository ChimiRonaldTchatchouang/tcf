<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\SendAdminMessage;
use App\Mail\AdminMessageMail;
use App\Models\AdminMessage;
use App\Models\User;
use App\Services\Admin\Audit;
use App\Services\Messages\Audience;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/** E-mails écrits par l'équipe : aperçu, envoi d'essai, envoi à un apprenant ou à un groupe, historique. */
class MessageController extends Controller
{
    /** GET /admin/messages : historique et taille de chaque groupe. */
    public function index(Audience $audience): JsonResponse
    {
        $page = AdminMessage::query()->with('user')->orderByDesc('id')->paginate(20);
        $sizes = collect(AdminMessage::AUDIENCES)->reject(fn ($a) => $a === 'user')
            ->mapWithKeys(fn ($a) => [$a => $audience->query($a)->count()]);

        return response()->json([
            'audiences' => $sizes,
            'data' => $page->getCollection()->map(fn (AdminMessage $m) => [
                'id' => $m->id,
                'audience' => $m->audience,
                'user' => $m->user ? ['id' => $m->user->id, 'first_name' => $m->user->first_name, 'email' => $m->user->email] : null,
                'subject' => $m->subject,
                'recipients' => $m->recipients,
                'sent_by' => $m->sent_by_email,
                'created_at' => $m->created_at?->toIso8601String(),
            ])->values(),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }

    /** POST /admin/messages/preview : rendu HTML (prénom d'exemple) et nombre de destinataires. */
    public function preview(Request $request, Audience $audience): JsonResponse
    {
        $data = $this->validated($request);
        $message = new AdminMessage($data);
        $sample = $this->target($data) ?? $request->user();

        return response()->json([
            'recipients' => $audience->query($data['audience'], $data['user_id'] ?? null)->count(),
            'subject' => AdminMessageMail::personalize($data['subject'], $sample),
            'html' => (new AdminMessageMail($message, $sample))->locale($sample->locale ?: 'fr')->render(),
        ]);
    }

    /** POST /admin/messages/test : envoie l'e-mail à l'admin connecté seulement. */
    public function test(Request $request, Audit $audit): JsonResponse
    {
        $data = $this->validated($request);
        $admin = $request->user();
        Mail::to($admin->email)->locale($admin->locale ?: 'fr')->sendNow(new AdminMessageMail(new AdminMessage($data), $admin));
        $audit->log('message.tested', 'user', $admin->id, $admin->email, ['subject' => $data['subject']]);

        return response()->json(['sent_to' => $admin->email]);
    }

    /** POST /admin/messages : envoi. Un groupe exige de recopier le nombre de destinataires (confirm_count). */
    public function store(Request $request, Audience $audience, Audit $audit): JsonResponse
    {
        $data = $this->validated($request);
        $count = $audience->query($data['audience'], $data['user_id'] ?? null)->count();
        if ($count === 0) {
            throw ValidationException::withMessages(['audience' => __('admin.message_no_recipient')]);
        }
        if ($data['audience'] !== 'user' && (int) $request->input('confirm_count') !== $count) {
            throw ValidationException::withMessages(['confirm_count' => __('admin.message_confirm', ['count' => $count])]);
        }

        $message = AdminMessage::query()->create([
            ...$data,
            'user_id' => $data['audience'] === 'user' ? $data['user_id'] : null,
            'recipients' => $count,
            'sent_by' => $request->user()->id,
            'sent_by_email' => $request->user()->email,
        ]);
        SendAdminMessage::dispatch($message);
        $audit->log('message.sent', 'message', $message->id, $message->subject, ['audience' => $message->audience, 'recipients' => $count]);

        return response()->json(['id' => $message->id, 'recipients' => $count], 201);
    }

    /** @return array{audience: string, user_id?: int|null, subject: string, body: string, cta: string} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'audience' => ['required', Rule::in(AdminMessage::AUDIENCES)],
            'user_id' => ['nullable', 'required_if:audience,user', 'integer', 'exists:users,id'],
            'subject' => ['required', 'string', 'max:150'],
            'body' => ['required', 'string', 'max:5000'],
            'cta' => ['nullable', Rule::in(AdminMessage::CTAS)],
        ]) + ['cta' => 'none'];
    }

    private function target(array $data): ?User
    {
        return $data['audience'] === 'user' && isset($data['user_id']) ? User::query()->find($data['user_id']) : null;
    }
}
