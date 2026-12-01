import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Pagination } from '@/components/store/pagination';
import type { Option, PageLink } from '@/types';
import { formatMoney } from '@/lib/format';
import { Link, router } from '@inertiajs/react';

interface Rfq {
    id: string;
    reference: string;
    status: string;
    contact_name: string;
    email: string;
    phone: string | null;
    company: string | null;
    needed_by: string | null;
    notes: string | null;
    items: { description: string; quantity: number; specifications: string | null }[];
    created_at: string;
    quotations: { id: string; reference: string; status: string; total: string }[];
}

export default function Rfqs({ rfqs, statuses, filters }: { rfqs: { data: Rfq[]; links: PageLink[] }; statuses: Option[]; filters: { status?: string } }) {
    return (
        <AdminPage title="Requests for quotation" breadcrumbs={[{ title: 'RFQs', href: '#' }]}>
            <div className="flex flex-wrap gap-2">
                {[{ value: '', label: 'All' }, ...statuses].map((s) => (
                    <button
                        key={s.value}
                        onClick={() => router.get(route('admin.rfqs.index'), s.value ? { status: s.value } : {}, { preserveState: true })}
                        className={`rounded-full border px-3 py-1 text-xs ${(filters.status ?? '') === s.value ? 'bg-ink border-ink text-white' : 'bg-card'}`}
                    >
                        {s.label}
                    </button>
                ))}
            </div>

            <div className="space-y-3">
                {rfqs.data.length === 0 && <p className="text-muted-foreground bg-card rounded-xl border p-10 text-center text-sm">No RFQs.</p>}
                {rfqs.data.map((r) => (
                    <article key={r.id} className="bg-card rounded-xl border p-5">
                        <div className="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p className="font-semibold">
                                    {r.reference} <StatusPill value={r.status} className="ml-1 align-middle" />
                                </p>
                                <p className="text-muted-foreground text-xs">
                                    {r.contact_name}
                                    {r.company && ` · ${r.company}`} · {r.email}
                                    {r.phone && ` · ${r.phone}`} · {r.created_at}
                                    {r.needed_by && ` · needed by ${r.needed_by}`}
                                </p>
                            </div>
                            <select
                                aria-label="Update status"
                                value={r.status}
                                onChange={(e) => router.patch(route('admin.rfqs.update', r.id), { status: e.target.value }, { preserveScroll: true })}
                                className="bg-card h-8 rounded-lg border px-2 text-xs"
                            >
                                {statuses.map((s) => (
                                    <option key={s.value} value={s.value}>
                                        {s.label}
                                    </option>
                                ))}
                            </select>
                        </div>
                        <ul className="mt-3 space-y-1 text-sm">
                            {r.items.map((i, idx) => (
                                <li key={idx}>
                                    <span className="font-semibold tabular-nums">{i.quantity}×</span> {i.description}
                                    {i.specifications && <span className="text-muted-foreground"> — {i.specifications}</span>}
                                </li>
                            ))}
                        </ul>
                        {r.notes && <p className="bg-muted/60 mt-3 rounded-lg p-3 text-xs">{r.notes}</p>}
                        <div className="mt-3 flex flex-wrap items-center gap-2 border-t pt-3">
                            {r.quotations.map((q) => (
                                <Link key={q.id} href={route('admin.quotations.edit', q.id)} className="bg-muted inline-flex items-center gap-2 rounded-full px-3 py-1 text-xs hover:underline">
                                    {q.reference} · {formatMoney(q.total)} <StatusPill value={q.status} />
                                </Link>
                            ))}
                            {!['ACCEPTED', 'CLOSED'].includes(r.status) && (
                                <button onClick={() => router.post(route('admin.quotations.create', r.id))} className="bg-ink rounded-full px-3 py-1 text-xs font-semibold text-white">
                                    {r.quotations.length ? 'New revision' : 'Prepare quotation'}
                                </button>
                            )}
                        </div>
                    </article>
                ))}
            </div>
            <Pagination links={rfqs.links} />
        </AdminPage>
    );
}
