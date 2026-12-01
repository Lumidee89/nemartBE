import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn } from '@/components/admin/ui';
import { formatMoney } from '@/lib/format';
import { Link, router } from '@inertiajs/react';

interface Props {
    customer: {
        id: string;
        name: string;
        email: string;
        phone: string | null;
        is_active: boolean;
        joined: string;
        company: string | null;
        addresses: string[];
        orders: { id: string; reference: string; status: string; payment_status: string; total: string; at: string }[];
        rfqs: { reference: string; status: string }[];
        cases: { id: string; reference: string; subject: string; status: string }[];
    };
    canManage: boolean;
}

export default function CustomerShow({ customer, canManage }: Props) {
    return (
        <AdminPage
            title={customer.name}
            breadcrumbs={[
                { title: 'Customers', href: route('admin.customers.index') },
                { title: customer.name, href: '#' },
            ]}
            actions={
                canManage && (
                    <Btn
                        variant={customer.is_active ? 'danger' : 'brand'}
                        onClick={() => confirm(customer.is_active ? 'Deactivate this account? They will be signed out everywhere.' : 'Re-activate this account?') && router.post(route('admin.customers.toggle', customer.id), {}, { preserveScroll: true })}
                    >
                        {customer.is_active ? 'Deactivate account' : 'Re-activate account'}
                    </Btn>
                )
            }
        >
            <div className="grid gap-6 xl:grid-cols-[1fr_340px]">
                <div className="space-y-6">
                    <Panel title={`Orders (${customer.orders.length})`}>
                        <ul className="divide-y text-sm">
                            {customer.orders.length === 0 && <li className="text-muted-foreground">No orders.</li>}
                            {customer.orders.map((o) => (
                                <li key={o.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                                    <Link href={route('admin.orders.show', o.id)} className="font-medium hover:underline">
                                        {o.reference}
                                    </Link>
                                    <span className="text-muted-foreground text-xs">{o.at}</span>
                                    <span className="flex gap-1">
                                        <StatusPill value={o.status} />
                                        <StatusPill value={o.payment_status} />
                                    </span>
                                    <span className="tabular-nums">{formatMoney(o.total)}</span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                    <Panel title="Support cases">
                        <ul className="divide-y text-sm">
                            {customer.cases.length === 0 && <li className="text-muted-foreground">None.</li>}
                            {customer.cases.map((c) => (
                                <li key={c.id} className="flex items-center justify-between gap-2 py-2">
                                    <Link href={route('admin.support.show', c.id)} className="hover:underline">
                                        {c.reference} — {c.subject}
                                    </Link>
                                    <StatusPill value={c.status} />
                                </li>
                            ))}
                        </ul>
                    </Panel>
                </div>
                <Panel title="Profile">
                    <dl className="space-y-2 text-sm">
                        <div>
                            <dt className="text-muted-foreground text-xs">Email</dt>
                            <dd>{customer.email}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Phone</dt>
                            <dd>{customer.phone ?? '—'}</dd>
                        </div>
                        {customer.company && (
                            <div>
                                <dt className="text-muted-foreground text-xs">Company</dt>
                                <dd>{customer.company}</dd>
                            </div>
                        )}
                        <div>
                            <dt className="text-muted-foreground text-xs">Joined</dt>
                            <dd>{customer.joined}</dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Status</dt>
                            <dd>
                                <StatusPill value={customer.is_active ? 'PUBLISHED' : 'REJECTED'} />
                            </dd>
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">Addresses</dt>
                            {customer.addresses.map((a, i) => (
                                <dd key={i} className="text-xs">
                                    {a}
                                </dd>
                            ))}
                        </div>
                        <div>
                            <dt className="text-muted-foreground text-xs">RFQs</dt>
                            {customer.rfqs.map((r) => (
                                <dd key={r.reference} className="text-xs">
                                    {r.reference} · {r.status}
                                </dd>
                            ))}
                        </div>
                    </dl>
                </Panel>
            </div>
        </AdminPage>
    );
}
