import { AdminPage } from '@/components/admin/admin-page';
import { Pagination } from '@/components/store/pagination';
import type { PageLink } from '@/types';
import { router } from '@inertiajs/react';
import { Fragment, useState } from 'react';

interface Log {
    id: string;
    action: string;
    actor: string;
    subject: string | null;
    old_values: Record<string, unknown> | null;
    new_values: Record<string, unknown> | null;
    meta: Record<string, unknown> | null;
    ip_address: string | null;
    at: string;
}

export default function AuditLogs({ logs, filters }: { logs: { data: Log[]; links: PageLink[] }; filters: { action?: string } }) {
    const [action, setAction] = useState(filters.action ?? '');
    const [open, setOpen] = useState<string | null>(null);

    return (
        <AdminPage title="Audit log" breadcrumbs={[{ title: 'Audit log', href: '#' }]}>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    router.get(route('admin.audit-logs'), action ? { action } : {}, { preserveState: true });
                }}
                className="flex max-w-md gap-2"
            >
                <input value={action} onChange={(e) => setAction(e.target.value)} placeholder="Filter by action prefix, e.g. compliance." className="input" />
                <button className="bg-ink rounded-lg px-4 text-sm font-semibold text-white">Filter</button>
            </form>

            <div className="bg-card overflow-x-auto rounded-xl border">
                <table className="w-full min-w-[760px] text-sm">
                    <thead className="text-muted-foreground border-b text-left text-xs">
                        <tr>
                            <th className="p-3 font-medium">When</th>
                            <th className="p-3 font-medium">Action</th>
                            <th className="p-3 font-medium">Actor</th>
                            <th className="p-3 font-medium">Subject</th>
                            <th className="p-3 font-medium">IP</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {logs.data.map((l) => (
                            <Fragment key={l.id}>
                                <tr className="hover:bg-muted/40 cursor-pointer" onClick={() => setOpen(open === l.id ? null : l.id)}>
                                    <td className="text-muted-foreground p-3 text-xs whitespace-nowrap">{l.at}</td>
                                    <td className="p-3">
                                        <code className="bg-muted rounded px-1.5 py-0.5 text-xs">{l.action}</code>
                                    </td>
                                    <td className="p-3 text-xs">{l.actor}</td>
                                    <td className="text-muted-foreground p-3 text-xs">{l.subject ?? '—'}</td>
                                    <td className="text-muted-foreground p-3 text-xs">{l.ip_address ?? '—'}</td>
                                </tr>
                                {open === l.id && (
                                    <tr className="bg-muted/30">
                                        <td colSpan={5} className="p-3">
                                            <div className="grid gap-3 text-xs md:grid-cols-3">
                                                <Json title="Before" value={l.old_values} />
                                                <Json title="After" value={l.new_values} />
                                                <Json title="Context" value={l.meta} />
                                            </div>
                                        </td>
                                    </tr>
                                )}
                            </Fragment>
                        ))}
                    </tbody>
                </table>
            </div>
            <Pagination links={logs.links} />
        </AdminPage>
    );
}

function Json({ title, value }: { title: string; value: Record<string, unknown> | null }) {
    return (
        <div>
            <p className="text-muted-foreground mb-1 font-medium">{title}</p>
            <pre className="bg-card max-h-56 overflow-auto rounded-lg border p-2 text-[11px]">{value ? JSON.stringify(value, null, 2) : '—'}</pre>
        </div>
    );
}
