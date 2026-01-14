<?php

namespace App\Services;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditService
{
    public function log(
        int $actorUserId,
        string $action,
        string $module,
        string $entityType = null,
        int $entityId = null,
        string $summary = null,
        array $meta = [],
        string $ip = null,
        string $userAgent = null
    ): void {
        \DB::table('audit_logs')->insert([
            'actor_user_id' => $actorUserId,
            'action' => $action,
            'module' => $module,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'summary' => $summary,
            'meta' => empty($meta) ? null : json_encode($meta),
            'ip_address' => $ip,
            'user_agent' => $userAgent,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function allowed(
        string $action,
        string $module,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $summary = null,
        array $meta = []
    ): void {
        $this->log(
            actorUserId: Auth::id() ?? 0,
            action: $action,
            module: $module,
            entityType: $entityType,
            entityId: $entityId,
            summary: $summary,
            meta: $meta + ['result' => 'allowed'],
            ip: Request::ip(),
            userAgent: Request::userAgent()
        );
    }

    public function denied(
        string $action,
        string $module,
        ?string $entityType = null,
        ?int $entityId = null,
        ?string $summary = null,
        array $meta = []
    ): void {
        $this->log(
            actorUserId: Auth::id() ?? 0,
            action: $action,
            module: $module,
            entityType: $entityType,
            entityId: $entityId,
            summary: $summary,
            meta: $meta + ['result' => 'denied'],
            ip: Request::ip(),
            userAgent: Request::userAgent()
        );
    }
}
