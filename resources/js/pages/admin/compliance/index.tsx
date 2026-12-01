import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import InputError from '@/components/input-error';
import { Link, useForm } from '@inertiajs/react';
import { FileText, ShieldCheck } from 'lucide-react';
import { useState } from 'react';

interface QueueItem {
    id: string;
    name: string;
    sku: string;
    model: string | null;
    category: string | null;
    brand: string | null;
    regulatory_class: string;
    documents: { id: string; type: string; title: string; status: string; document_number: string | null; expires_at: string | null }[];
    waiting: string;
}

interface Props {
    queue: QueueItem[];
    recent: { id: string; product: string | null; sku: string | null; decision: string; reason: string; reviewer: string; at: string }[];
    canReview: boolean;
}

export default function Compliance({ queue, recent, canReview }: Props) {
    return (
        <AdminPage title="Compliance review" breadcrumbs={[{ title: 'Compliance', href: '#' }]}>
            <p className="text-muted-foreground -mt-3 max-w-3xl text-sm">
                Regulated and controlled products cannot be published, purchased or fulfilled until approved here. Every decision records the reviewer, timestamp and
                reason, and is written to the audit log.
            </p>

            <div className="grid gap-6 xl:grid-cols-[1fr_380px]">
                <div className="space-y-4">
                    {queue.length === 0 && (
                        <Panel>
                            <div className="flex flex-col items-center py-10 text-center">
                                <ShieldCheck className="text-brand size-10" />
                                <p className="mt-3 font-semibold">Queue is clear</p>
                                <p className="text-muted-foreground text-sm">No products are awaiting a compliance decision.</p>
                            </div>
                        </Panel>
                    )}
                    {queue.map((item) => (
                        <QueueCard key={item.id} item={item} canReview={canReview} />
                    ))}
                </div>

                <Panel title="Recent decisions">
                    <ul className="space-y-4 text-sm">
                        {recent.length === 0 && <li className="text-muted-foreground">No decisions yet.</li>}
                        {recent.map((r) => (
                            <li key={r.id}>
                                <div className="flex items-center justify-between gap-2">
                                    <span className="truncate font-medium">{r.product}</span>
                                    <StatusPill value={r.decision} />
                                </div>
                                <p className="text-muted-foreground mt-0.5 text-xs">
                                    {r.reviewer} · {r.at}
                                </p>
                                <p className="mt-1 text-xs">{r.reason}</p>
                            </li>
                        ))}
                    </ul>
                </Panel>
            </div>
        </AdminPage>
    );
}

function QueueCard({ item, canReview }: { item: QueueItem; canReview: boolean }) {
    const [open, setOpen] = useState(false);
    const form = useForm({ decision: 'APPROVED', reason: '', valid_until: '' });

    return (
        <Panel>
            <div className="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <Link href={route('admin.products.edit', item.id)} className="font-semibold hover:underline">
                        {item.name}
                    </Link>
                    <p className="text-muted-foreground text-xs">
                        {item.sku} · {item.brand} · {item.category} · waiting {item.waiting}
                    </p>
                </div>
                <StatusPill value={item.regulatory_class} />
            </div>

            <ul className="mt-4 space-y-2">
                {item.documents.map((d) => (
                    <li key={d.id} className="bg-muted/60 flex items-center justify-between gap-2 rounded-lg px-3 py-2 text-sm">
                        <span className="flex items-center gap-2">
                            <FileText className="text-muted-foreground size-4" />
                            {d.title} <span className="text-muted-foreground text-xs">({d.type.replaceAll('_', ' ').toLowerCase()})</span>
                        </span>
                        <StatusPill value={d.status} />
                    </li>
                ))}
            </ul>

            {canReview &&
                (open ? (
                    <form
                        className="mt-4 space-y-3 border-t pt-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post(route('admin.compliance.decide', item.id), { preserveScroll: true });
                        }}
                    >
                        <div className="flex gap-2">
                            {(['APPROVED', 'REJECTED'] as const).map((d) => (
                                <button
                                    type="button"
                                    key={d}
                                    onClick={() => form.setData('decision', d)}
                                    className={`flex-1 rounded-lg border px-3 py-2 text-sm font-semibold ${form.data.decision === d ? (d === 'APPROVED' ? 'bg-brand text-ink border-brand' : 'border-red-600 bg-red-600 text-white') : ''}`}
                                >
                                    {d === 'APPROVED' ? 'Approve' : 'Reject'}
                                </button>
                            ))}
                        </div>
                        <textarea
                            required
                            minLength={5}
                            rows={3}
                            className="input h-auto py-2"
                            placeholder="Reason (required) — e.g. EUC #123 verified against NSA register; import permit valid to 2027-06."
                            value={form.data.reason}
                            onChange={(e) => form.setData('reason', e.target.value)}
                        />
                        <InputError message={form.errors.reason} />
                        {form.data.decision === 'APPROVED' && (
                            <label className="block text-xs">
                                <span className="text-muted-foreground">Approval valid until (optional)</span>
                                <input type="date" className="input mt-1" value={form.data.valid_until} onChange={(e) => form.setData('valid_until', e.target.value)} />
                            </label>
                        )}
                        <div className="flex justify-end gap-2">
                            <button type="button" onClick={() => setOpen(false)} className="rounded-lg border px-4 py-2 text-sm">
                                Cancel
                            </button>
                            <button disabled={form.processing} className="bg-ink rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-50">
                                Record decision
                            </button>
                        </div>
                    </form>
                ) : (
                    <button onClick={() => setOpen(true)} className="bg-ink mt-4 rounded-lg px-4 py-2 text-sm font-semibold text-white">
                        Review
                    </button>
                ))}
        </Panel>
    );
}
