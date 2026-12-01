<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $this->authorize('audit.view');

        $logs = AuditLog::query()->with('actor:id,name,email')
            ->when($request->string('action')->toString(), fn ($q, $a) => $q->where('action', 'like', "{$a}%"))
            ->latest('created_at')
            ->paginate(30)->withQueryString()
            ->through(fn (AuditLog $l) => [
                'id' => $l->id, 'action' => $l->action,
                'actor' => $l->actor ? $l->actor->name.' <'.$l->actor->email.'>' : 'System',
                'subject' => $l->auditable_type ? class_basename($l->auditable_type).' #'.substr((string) $l->auditable_id, -8) : null,
                'old_values' => $l->old_values, 'new_values' => $l->new_values, 'meta' => $l->meta,
                'ip_address' => $l->ip_address, 'at' => $l->created_at->toDayDateTimeString(),
            ]);

        return Inertia::render('admin/audit-logs', ['logs' => $logs, 'filters' => $request->only('action')]);
    }
}
