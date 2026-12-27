<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactRequest;
use App\Models\User;
use App\Services\Access\AccessService;
use App\Services\Admin\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Accès complet activé à la main (paiement Orange Money vérifié par l'admin) et demandes reçues par le site :
 * preuves de paiement, questions, contacts laissés à l'assistant WhatsApp.
 */
class AccessController extends Controller
{
    /** POST /admin/users/{user}/access : active (ou prolonge) l'accès complet. */
    public function grant(Request $request, User $user, AccessService $access, Audit $audit): JsonResponse
    {
        $data = $request->validate([
            'days' => ['nullable', 'integer', 'between:1,366'],
            'note' => ['nullable', 'string', 'max:300'],
            'amount_xaf' => ['nullable', 'integer', 'between:0,1000000'],
        ]);
        $pass = $access->grant($user, $request->user(), $data['days'] ?? null, note: $data['note'] ?? null, amount: $data['amount_xaf'] ?? null);
        $audit->log('access.granted', 'user', $user->id, $user->email, array_filter([
            'pass' => $pass->id, 'amount_xaf' => $pass->amount_xaf, 'ends_at' => $pass->ends_at?->toIso8601String(), 'note' => $data['note'] ?? null,
        ]));

        return response()->json(['access' => $user->fresh()->accessState()], 201);
    }

    /** DELETE /admin/users/{user}/access : retire l'accès (erreur d'activation, remboursement). */
    public function revoke(User $user, AccessService $access, Audit $audit): JsonResponse
    {
        $count = $access->revoke($user);
        $audit->log('access.revoked', 'user', $user->id, $user->email, ['passes' => $count]);

        return response()->json(['access' => $user->fresh()->accessState()]);
    }

    /** GET /admin/requests : demandes du site, les plus récentes d'abord, 25 par page. */
    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:new,done,rejected,all'],
            'kind' => ['nullable', 'in:'.implode(',', ContactRequest::KINDS)],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $status = $data['status'] ?? 'new';

        $page = ContactRequest::query()->with('user')
            ->when($status !== 'all', fn ($q) => $q->where('status', $status))
            ->when($data['kind'] ?? null, fn ($q, $kind) => $q->where('kind', $kind))
            ->orderByDesc('id')
            ->paginate(25);

        return response()->json([
            'data' => $page->getCollection()->map(fn (ContactRequest $r) => $this->present($r))->values(),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
            'counts' => ContactRequest::query()->where('status', 'new')->selectRaw('kind, COUNT(*) as n')->groupBy('kind')->pluck('n', 'kind'),
        ]);
    }

    /** POST /admin/requests/{id}/approve : paiement vérifié → accès activé sur le compte de cette adresse e-mail. */
    public function approve(Request $request, ContactRequest $contact, AccessService $access, Audit $audit): JsonResponse
    {
        if ($contact->kind !== 'payment' || $contact->status !== 'new') {
            throw ValidationException::withMessages(['request' => __('admin.request_not_pending')]);
        }
        $data = $request->validate(['user_id' => ['nullable', 'integer', 'exists:users,id']]);
        $user = isset($data['user_id']) ? User::query()->find($data['user_id'])
            : ($contact->user ?? ($contact->email ? User::query()->where('email', $contact->email)->first() : null));
        if (! $user) {
            throw ValidationException::withMessages(['request' => __('admin.request_no_account')]);
        }

        $pass = $access->grant($user, $request->user(), request: $contact);
        $contact->forceFill(['status' => 'done', 'user_id' => $user->id, 'handled_by' => $request->user()->id, 'handled_at' => now()])->save();
        $audit->log('access.granted', 'user', $user->id, $user->email, ['pass' => $pass->id, 'request' => $contact->id]);

        return response()->json(['request' => $this->present($contact->fresh('user'))]);
    }

    /** POST /admin/requests/{id}/close : traitée (question répondue) ou refusée (paiement introuvable). */
    public function close(Request $request, ContactRequest $contact, Audit $audit): JsonResponse
    {
        $data = $request->validate(['status' => ['required', 'in:done,rejected,new']]);
        $contact->forceFill([
            'status' => $data['status'],
            'handled_by' => $data['status'] === 'new' ? null : $request->user()->id,
            'handled_at' => $data['status'] === 'new' ? null : now(),
        ])->save();
        $audit->log('request.'.$data['status'], 'request', $contact->id, $contact->name);

        return response()->json(['request' => $this->present($contact->fresh('user'))]);
    }

    /** GET /admin/requests/{id}/proof : capture du paiement (stockage privé, jamais servie publiquement). */
    public function proof(ContactRequest $contact, Audit $audit): StreamedResponse
    {
        abort_unless($contact->proof_path && Storage::disk('local')->exists($contact->proof_path), 404);
        $audit->log('request.proof_viewed', 'request', $contact->id, $contact->name);

        return Storage::disk('local')->response($contact->proof_path, null, ['Cache-Control' => 'private, no-store']);
    }

    /** @return array<string, mixed> */
    private function present(ContactRequest $r): array
    {
        $user = $r->user ?? ($r->email ? User::query()->where('email', $r->email)->first() : null);

        return [
            'id' => $r->id,
            'kind' => $r->kind,
            'status' => $r->status,
            'name' => $r->name,
            'email' => $r->email,
            'phone' => $r->phone,
            'payer_phone' => $r->payer_phone,
            'transaction_ref' => $r->transaction_ref,
            'amount_xaf' => $r->amount_xaf,
            'message' => $r->message,
            'has_proof' => $r->proof_path !== null,
            'created_at' => $r->created_at?->toIso8601String(),
            'handled_at' => $r->handled_at?->toIso8601String(),
            'user' => $user ? ['id' => $user->id, 'first_name' => $user->first_name, 'email' => $user->email, 'access' => $user->accessState()] : null,
        ];
    }
}
