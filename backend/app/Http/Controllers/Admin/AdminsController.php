<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\User;
use App\Services\Admin\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/** Comptes administrateurs et journal d'audit. */
class AdminsController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(['data' => User::query()->where('role', 'admin')->orderBy('id')->get()->map(fn (User $u) => [
            'id' => $u->id, 'first_name' => $u->first_name, 'email' => $u->email, 'status' => $u->status,
            'last_active_at' => $u->last_active_at?->toIso8601String(), 'created_at' => $u->created_at?->toIso8601String(),
        ])]);
    }

    /** POST /admin/admins : donne le rôle admin à un compte existant (il devra vérifier son e-mail à chaque session). */
    public function store(Request $request, Audit $audit): JsonResponse
    {
        $data = $request->validate(['email' => ['required', 'email', 'max:190']]);
        $user = User::query()->where('email', mb_strtolower(trim($data['email'])))->first();
        if (! $user) {
            throw ValidationException::withMessages(['email' => __('admin.no_account')]);
        }
        if ($user->isSuspended()) {
            throw ValidationException::withMessages(['email' => __('admin.suspended_account')]);
        }
        if (! $user->isAdmin()) {
            $user->forceFill(['role' => 'admin'])->save();
            $audit->log('admin.granted', 'user', $user->id, $user->email);
        }

        return response()->json(['id' => $user->id], 201);
    }

    public function destroy(Request $request, User $user, Audit $audit): JsonResponse
    {
        if ($request->user()->is($user)) {
            throw ValidationException::withMessages(['user' => __('admin.not_self')]);
        }
        if ($user->isAdmin()) {
            $user->forceFill(['role' => 'learner'])->save();
            $audit->log('admin.revoked', 'user', $user->id, $user->email);
        }

        return response()->json(null, 204);
    }

    public function audit(Request $request): JsonResponse
    {
        $data = $request->validate([
            'action' => ['nullable', 'string', 'max:48'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);
        $page = AdminAuditLog::query()
            ->when($data['action'] ?? null, fn ($q, $a) => $q->where('action', $a))
            ->latest('id')->paginate(30);

        return response()->json([
            'data' => $page->getCollection()->map(fn (AdminAuditLog $l) => [
                'id' => $l->id, 'admin' => $l->admin_email, 'action' => $l->action, 'target_type' => $l->target_type,
                'target_id' => $l->target_id, 'target_label' => $l->target_label, 'meta' => $l->meta, 'ip' => $l->ip,
                'created_at' => $l->created_at?->toIso8601String(),
            ])->values(),
            'actions' => AdminAuditLog::query()->distinct()->orderBy('action')->pluck('action'),
            'meta' => ['page' => $page->currentPage(), 'pages' => $page->lastPage(), 'total' => $page->total()],
        ]);
    }
}
