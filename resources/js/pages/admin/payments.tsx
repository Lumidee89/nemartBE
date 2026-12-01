import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Pagination } from '@/components/store/pagination';
import { formatMoney } from '@/lib/format';
import type { Option, PageLink } from '@/types';
import { Link, router } from '@inertiajs/react';
import { RefreshCw } from 'lucide-react';

interface Row {
    id: string;
    reference: string;
    provider: string;
    status: string;
    amount: string;
    currency: string;
    channel: string | null;
    gateway_reference: string | null;
    failure_reason: string | null;
    order: { id: string; reference: string; status: string } | null;
    created_at: string;
    verified_at: string | null;
}

interface Props {
    payments: { data: Row[]; links: PageLink[] };
    summary: { captured: string; refunded: string; net: string; pending: number; failed: number };
    statuses: Option[];
    filters: { status?: string };
    gateway: string;
}

export default function Payments({ payments, summary, statuses, filters, gateway }: Props) {
    return (
        <AdminPage title="Payments & reconciliation" breadcrumbs={[{ title: 'Payments', href: '#' }]}>
            {gateway === 'fake' && (
                <p className="rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-xs text-amber-900">
                    Test gateway active — set <code>PAYMENT_GATEWAY</code> to <code>paystack</code> or <code>flutterwave</code> in .env for real payments.
                </p>
            )}
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-5">
                <Tile label="Captured" value={formatMoney(summary.captured)} />
                <Tile label="Refunded" value={formatMoney(summary.refunded)} />
                <Tile label="Net" value={formatMoney(summary.net)} />
                <Tile label="Pending attempts" value={summary.pending} />
                <Tile label="Failed / abandoned" value={summary.failed} />
            </div>

            <div className="flex flex-wrap gap-2">
                {[{ value: '', label: 'All' }, ...statuses].map((s) => (
                    <button
                        key={s.value}
                        onClick={() => router.get(route('admin.payments.index'), s.value ? { status: s.value } : {}, { preserveState: true })}
                        className={`rounded-full border px-3 py-1 text-xs ${(filters.status ?? '') === s.value ? 'bg-ink border-ink text-white' : 'bg-card'}`}
                    >
                        {s.label}
                    </button>
                ))}
            </div>

            <div className="bg-card overflow-x-auto rounded-xl border">
                <table className="w-full min-w-[860px] text-sm">
                    <thead className="text-muted-foreground border-b text-left text-xs">
                        <tr>
                            <th className="p-3 font-medium">Reference</th>
                            <th className="p-3 font-medium">Order</th>
                            <th className="p-3 text-right font-medium">Amount</th>
                            <th className="p-3 font-medium">Status</th>
                            <th className="p-3 font-medium">Created / verified</th>
                            <th className="p-3" />
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {payments.data.map((p) => (
                            <tr key={p.id}>
                                <td className="p-3">
                                    <span className="font-mono text-xs">{p.reference}</span>
                                    <p className="text-muted-foreground text-xs">
                                        {p.provider}
                                        {p.channel && ` · ${p.channel}`}
                                        {p.gateway_reference && ` · ${p.gateway_reference}`}
                                    </p>
                                </td>
                                <td className="p-3">
                                    {p.order && (
                                        <Link href={route('admin.orders.show', p.order.id)} className="hover:underline">
                                            {p.order.reference}
                                        </Link>
                                    )}
                                </td>
                                <td className="p-3 text-right tabular-nums">{formatMoney(p.amount, p.currency)}</td>
                                <td className="p-3">
                                    <StatusPill value={p.status} />
                                    {p.failure_reason && <p className="mt-1 text-xs text-red-600">{p.failure_reason}</p>}
                                </td>
                                <td className="text-muted-foreground p-3 text-xs">
                                    {p.created_at}
                                    {p.verified_at && <span className="block">✓ {p.verified_at}</span>}
                                </td>
                                <td className="p-3 text-right">
                                    {p.status === 'PENDING' && (
                                        <button
                                            title="Re-verify with gateway"
                                            aria-label="Re-verify with gateway"
                                            onClick={() => router.post(route('admin.payments.verify', p.id), {}, { preserveScroll: true })}
                                            className="hover:bg-muted rounded p-1.5"
                                        >
                                            <RefreshCw className="size-4" />
                                        </button>
                                    )}
                                </td>
                            </tr>
                        ))}
                    </tbody>
                </table>
            </div>
            <Pagination links={payments.links} />
        </AdminPage>
    );
}

function Tile({ label, value }: { label: string; value: string | number }) {
    return (
        <div className="bg-card rounded-xl border p-4">
            <p className="text-muted-foreground text-xs">{label}</p>
            <p className="mt-2 text-2xl font-bold tabular-nums">{value}</p>
        </div>
    );
}
