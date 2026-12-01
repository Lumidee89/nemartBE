import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Pagination } from '@/components/store/pagination';
import { formatMoney } from '@/lib/format';
import type { Option, PageLink } from '@/types';
import { Link, router } from '@inertiajs/react';
import { Search, ShieldAlert } from 'lucide-react';
import { useState } from 'react';

interface Row {
    id: string;
    reference: string;
    customer: string;
    email: string;
    status: string;
    payment_status: string;
    total: string;
    currency: string;
    items_count: number;
    requires_compliance_check: boolean;
    placed: string;
}

interface Props {
    orders: { data: Row[]; links: PageLink[] };
    filters: Record<string, string | undefined>;
    statuses: Option[];
    paymentStatuses: Option[];
}

export default function OrdersIndex({ orders, filters, statuses, paymentStatuses }: Props) {
    const [q, setQ] = useState(filters.q ?? '');
    const apply = (patch: Record<string, string>) => router.get(route('admin.orders.index'), { ...filters, ...patch }, { preserveState: true, replace: true });

    return (
        <AdminPage title="Orders" breadcrumbs={[{ title: 'Orders', href: route('admin.orders.index') }]}>
            <div className="flex flex-wrap items-center gap-2">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        apply({ q });
                    }}
                    className="relative min-w-60 flex-1"
                >
                    <Search className="text-muted-foreground absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                    <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search reference or email…" className="bg-card h-9 w-full rounded-lg border pr-3 pl-9 text-sm" />
                </form>
                <select aria-label="Order status" value={filters.status ?? ''} onChange={(e) => apply({ status: e.target.value })} className="bg-card h-9 rounded-lg border px-3 text-sm">
                    <option value="">Status: All</option>
                    {statuses.map((s) => (
                        <option key={s.value} value={s.value}>
                            {s.label}
                        </option>
                    ))}
                </select>
                <select aria-label="Payment status" value={filters.payment_status ?? ''} onChange={(e) => apply({ payment_status: e.target.value })} className="bg-card h-9 rounded-lg border px-3 text-sm">
                    <option value="">Payment: All</option>
                    {paymentStatuses.map((s) => (
                        <option key={s.value} value={s.value}>
                            {s.label}
                        </option>
                    ))}
                </select>
            </div>

            <div className="bg-card overflow-x-auto rounded-xl border">
                <table className="w-full min-w-[820px] text-sm">
                    <thead className="text-muted-foreground border-b text-left text-xs">
                        <tr>
                            <th className="p-3 font-medium">Order</th>
                            <th className="p-3 font-medium">Customer</th>
                            <th className="p-3 text-right font-medium">Total</th>
                            <th className="p-3 font-medium">Order status</th>
                            <th className="p-3 font-medium">Payment</th>
                            <th className="p-3 font-medium">Placed</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {orders.data.map((o) => (
                            <tr key={o.id} className="hover:bg-muted/40">
                                <td className="p-3">
                                    <Link href={route('admin.orders.show', o.id)} className="inline-flex items-center gap-1.5 font-medium hover:underline">
                                        {o.reference}
                                        {o.requires_compliance_check && <ShieldAlert className="size-3.5 text-amber-600" aria-label="Contains regulated items" />}
                                    </Link>
                                    <p className="text-muted-foreground text-xs">{o.items_count} line(s)</p>
                                </td>
                                <td className="p-3">
                                    {o.customer}
                                    <p className="text-muted-foreground text-xs">{o.email}</p>
                                </td>
                                <td className="p-3 text-right tabular-nums">{formatMoney(o.total, o.currency)}</td>
                                <td className="p-3">
                                    <StatusPill value={o.status} />
                                </td>
                                <td className="p-3">
                                    <StatusPill value={o.payment_status} />
                                </td>
                                <td className="text-muted-foreground p-3 text-xs whitespace-nowrap">{o.placed}</td>
                            </tr>
                        ))}
                        {orders.data.length === 0 && (
                            <tr>
                                <td colSpan={6} className="text-muted-foreground p-10 text-center">
                                    No orders found.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
            <Pagination links={orders.links} />
        </AdminPage>
    );
}
