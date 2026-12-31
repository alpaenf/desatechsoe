<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Support\TenantContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

class AuditLogger
{
    public function log(
        string $action,
        string $description,
        ?Model $auditable = null,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $reason = null,
        ?int $villageId = null,
        ?int $userId = null,
        ?Request $request = null,
    ): AuditLog {
        $req = $request ?? (app()->bound('request') ? request() : null);
        $user = $userId ?? auth()->id();
        $resolvedVillageId = $villageId
            ?? ($auditable?->getAttribute('village_id'))
            ?? app(TenantContext::class)->id()
            ?? auth()->user()?->village_id;

        return AuditLog::create([
            'village_id' => $resolvedVillageId,
            'user_id' => $user,
            'action' => $action,
            'description' => $description,
            'auditable_type' => $auditable ? $auditable::class : null,
            'auditable_id' => $auditable?->getKey(),
            'old_values' => $oldValues ? $this->sanitize($oldValues) : null,
            'new_values' => $newValues ? $this->sanitize($newValues) : null,
            'ip_address' => $req?->ip(),
            'user_agent' => $req?->userAgent(),
            'reason' => $reason,
        ]);
    }

    /**
     * @param  array<string, mixed>  $values
     * @return array<string, mixed>
     */
    private function sanitize(array $values): array
    {
        $hiddenKeys = ['password', 'remember_token', 'two_factor_secret', 'two_factor_recovery_codes'];

        foreach ($hiddenKeys as $key) {
            if (array_key_exists($key, $values)) {
                $values[$key] = '[DISENYEMBUNYIKAN]';
            }
        }

        return $values;
    }
}
