<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;

class AuditLogger
{
    /** Attributes never written to the audit trail. */
    private const REDACTED = ['password', 'remember_token', 'cost_price'];

    public function log(string $action, ?Model $subject = null, array $old = [], array $new = [], array $meta = [], ?User $actor = null): AuditLog
    {
        $actor ??= Auth::user();

        return AuditLog::create([
            'actor_id' => $actor?->getKey(),
            'action' => $action,
            'auditable_type' => $subject?->getMorphClass(),
            'auditable_id' => $subject?->getKey(),
            'old_values' => $this->clean($old) ?: null,
            'new_values' => $this->clean($new) ?: null,
            'meta' => $meta ?: null,
            'ip_address' => Request::ip(),
            'user_agent' => substr((string) Request::userAgent(), 0, 500) ?: null,
        ]);
    }

    /** Log the dirty attributes of a model that was just saved. */
    public function logChanges(string $action, Model $subject, array $meta = []): ?AuditLog
    {
        $changes = $subject->getChanges();
        unset($changes['updated_at']);

        if ($changes === [] && ! $subject->wasRecentlyCreated) {
            return null;
        }

        $old = array_intersect_key($subject->getPrevious(), $changes);

        return $this->log($action, $subject, $old, $subject->wasRecentlyCreated ? $subject->attributesToArray() : $changes, $meta);
    }

    private function clean(array $values): array
    {
        $values = array_diff_key($values, array_flip(self::REDACTED));

        return array_map(fn ($v) => $v instanceof \BackedEnum ? $v->value : $v, $values);
    }
}
