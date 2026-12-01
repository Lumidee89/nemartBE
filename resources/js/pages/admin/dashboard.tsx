import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { formatMoney } from '@/lib/format';
import type { SharedData } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { AlertTriangle, CreditCard, FileText, Package, ShieldCheck, ShoppingCart, Truck, Users, Wallet } from 'lucide-react';

interface Props {
    stats: Record<'orders_to_fulfil' | 'orders_awaiting_payment' | 'products_published' | 'products_draft' | 'low_stock' | 'compliance_pending' | 'rfqs_open' | 'suppliers' | 'customers', number> & { stock_value: string; revenue_30d: string };
    availabilityBreakdown: { status: string; label: string; count: number }[];
    categoryBreakdown: { name: string; count: number }[];
    lowStock: { id: string; name: string; sku: string; stock_quantity: number; availability: string }[];
    recentActivity: { id: string; action: string; actor: string; at: string }[];
}

export default function AdminDashboard({ stats, availabilityBreakdown, categoryBreakdown, lowStock, recentActivity }: Props) {
    const { auth } = usePage<SharedData>().props;
    const maxCat = Math.max(1, ...categoryBreakdown.map((c) => c.count));
    const totalAvail = Math.max(1, availabilityBreakdown.reduce((s, a) => s + a.count, 0));

    const tiles = [
        { label: 'Orders to fulfil', value: stats.orders_to_fulfil, sub: `${stats.orders_awaiting_payment} awaiting payment`, icon: ShoppingCart, href: route('admin.orders.index'), alert: stats.orders_to_fulfil > 0 },
        { label: 'Revenue (30 days)', value: formatMoney(stats.revenue_30d), sub: 'verified payments', icon: CreditCard, href: route('admin.payments.index') },
        { label: 'Published products', value: stats.products_published, sub: `${stats.products_draft} in draft`, icon: Package, href: route('admin.products.index') },
        { label: 'Compliance queue', value: stats.compliance_pending, sub: 'awaiting decision', icon: ShieldCheck, href: route('admin.compliance.index'), alert: stats.compliance_pending > 0 },
        { label: 'Low / out of stock', value: stats.low_stock, sub: 'need replenishment', icon: AlertTriangle, href: route('admin.products.index', { availability: 'LOW_STOCK' }), alert: stats.low_stock > 0 },
        { label: 'Open RFQs', value: stats.rfqs_open, sub: 'submitted or reviewing', icon: FileText, href: route('admin.rfqs.index') },
        { label: 'Stock value (owned)', value: formatMoney(stats.stock_value), sub: 'at selling price', icon: Wallet },
        { label: 'Suppliers', value: stats.suppliers, sub: 'on record', icon: Truck },
        { label: 'Customers', value: stats.customers, sub: 'registered', icon: Users },
    ];

    return (
        <AdminPage title={`Welcome, ${auth.user?.name}`} breadcrumbs={[{ title: 'Overview', href: '/admin' }]}>
            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                {tiles.map((t) => {
                    const body = (
                        <div className="bg-card hover:border-ink/30 relative h-full rounded-xl border p-5 transition">
                            <div className="flex items-start justify-between">
                                <p className="text-muted-foreground text-xs font-medium">{t.label}</p>
                                <t.icon className={t.alert ? 'size-4 text-amber-600' : 'text-muted-foreground size-4'} />
                            </div>
                            <p className="mt-3 text-3xl font-bold tracking-tight tabular-nums">{t.value}</p>
                            <p className="text-muted-foreground mt-1 text-xs">{t.sub}</p>
                        </div>
                    );
                    return t.href ? (
                        <Link key={t.label} href={t.href}>
                            {body}
                        </Link>
                    ) : (
                        <div key={t.label}>{body}</div>
                    );
                })}
            </div>

            <div className="grid gap-4 lg:grid-cols-3">
                <Panel title="Products by category" className="lg:col-span-2">
                    <ul className="space-y-2.5">
                        {categoryBreakdown.map((c) => (
                            <li key={c.name} className="grid grid-cols-[minmax(0,14rem)_1fr_2rem] items-center gap-3 text-sm">
                                <span className="truncate">{c.name}</span>
                                <span className="bg-muted h-2 overflow-hidden rounded-full">
                                    <span className="bg-ink dark:bg-brand block h-full rounded-full" style={{ width: `${(c.count / maxCat) * 100}%` }} />
                                </span>
                                <span className="text-muted-foreground text-right tabular-nums">{c.count}</span>
                            </li>
                        ))}
                    </ul>
                </Panel>
                <Panel title="Availability">
                    <div className="flex h-3 overflow-hidden rounded-full">
                        {availabilityBreakdown
                            .filter((a) => a.count > 0)
                            .map((a, i) => (
                                <span
                                    key={a.status}
                                    title={`${a.label}: ${a.count}`}
                                    style={{ width: `${(a.count / totalAvail) * 100}%`, opacity: 1 - i * 0.14 }}
                                    className={a.status === 'IN_STOCK' ? 'bg-brand' : a.status === 'LOW_STOCK' ? 'bg-amber-400' : a.status === 'AVAILABLE_ON_ORDER' ? 'bg-sky-400' : 'bg-neutral-400'}
                                />
                            ))}
                    </div>
                    <ul className="mt-4 space-y-2 text-sm">
                        {availabilityBreakdown.map((a) => (
                            <li key={a.status} className="flex items-center justify-between">
                                <StatusPill value={a.status} />
                                <span className="tabular-nums">{a.count}</span>
                            </li>
                        ))}
                    </ul>
                </Panel>
            </div>

            <div className="grid gap-4 lg:grid-cols-2">
                {auth.permissions.includes('inventory.view') && (
                    <Panel title="Stock attention">
                        {lowStock.length === 0 ? (
                            <p className="text-muted-foreground text-sm">All stock levels healthy.</p>
                        ) : (
                            <ul className="divide-y text-sm">
                                {lowStock.map((p) => (
                                    <li key={p.id} className="flex items-center justify-between gap-3 py-2">
                                        <Link href={route('admin.products.edit', p.id)} className="min-w-0 hover:underline">
                                            <span className="block truncate font-medium">{p.name}</span>
                                            <span className="text-muted-foreground text-xs">{p.sku}</span>
                                        </Link>
                                        <span className="flex items-center gap-2">
                                            <span className="tabular-nums">{p.stock_quantity}</span>
                                            <StatusPill value={p.availability} />
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </Panel>
                )}
                {auth.permissions.includes('audit.view') && (
                    <Panel title="Recent activity" actions={<Link href={route('admin.audit-logs')} className="text-xs hover:underline">View all</Link>}>
                        <ul className="divide-y text-sm">
                            {recentActivity.map((a) => (
                                <li key={a.id} className="flex items-center justify-between gap-3 py-2">
                                    <span>
                                        <code className="bg-muted rounded px-1.5 py-0.5 text-xs">{a.action}</code>
                                        <span className="text-muted-foreground ml-2 text-xs">by {a.actor}</span>
                                    </span>
                                    <span className="text-muted-foreground text-xs whitespace-nowrap">{a.at}</span>
                                </li>
                            ))}
                        </ul>
                    </Panel>
                )}
            </div>
        </AdminPage>
    );
}
