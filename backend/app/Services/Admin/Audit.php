<?php

namespace App\Services\Admin;

use App\Models\AdminAuditLog;
use App\Models\User;
use Illuminate\Http\Request;

/** Journal d'audit : chaque action admin (et chaque consultation d'une fiche) laisse une trace, sans secret. */
class Audit
{
    public function __construct(private Request $request) {}

    /** @param array<string, mixed> $meta */
    public function log(string $action, ?string $targetType = null, string|int|null $targetId = null, ?string $label = null, array $meta = []): AdminAuditLog
    {
        /** @var User|null $admin */
        $admin = $this->request->user();

        return AdminAuditLog::query()->create([
            'admin_id' => $admin?->id,
            'admin_email' => $admin?->email,
            'action' => $action,
            'target_type' => $targetType,
            'target_id' => $targetId === null ? null : (string) $targetId,
            'target_label' => $label === null ? null : mb_substr($label, 0, 190),
            'meta' => $meta ?: null,
            'ip' => $this->request->ip(),
        ]);
    }
}
