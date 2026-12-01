import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import type { OrderSummary, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { FileText, LogOut, MapPin, Settings, ShoppingBag } from 'lucide-react';

interface Props {
    orders: OrderSummary[];
    rfqs: { id: string; reference: string; status: string; status_label: string; created_at: string; items: { description: string; quantity: number }[] }[];
    addresses: { id: string; label: string | null; recipient_name: string; line1: string; city: string; state: string; phone: string; is_default: boolean }[];
}

export default function Account({ rfqs, addresses, orders }: Props) {
    const { auth } = usePage<SharedData>().props;

    return (
        <StoreLayout title="My Account">
            <div className="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="eyebrow">Welcome back</p>
                        <h1 className="font-display mt-1 text-5xl font-bold uppercase">{auth.user?.name}</h1>
                        <p className="text-muted-foreground text-sm">{auth.user?.email}</p>
                    </div>
                    <div className="flex gap-2">
                        <Link href={route('profile.edit')} className="inline-flex items-center gap-2 rounded-full border bg-white px-4 py-2 text-sm">
                            <Settings className="size-4" /> Settings
                        </Link>
                        <button onClick={() => router.post(route('logout'))} className="inline-flex items-center gap-2 rounded-full border bg-white px-4 py-2 text-sm">
                            <LogOut className="size-4" /> Sign out
                        </button>
                    </div>
                </div>

                <div className="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-4">
                    {[
                        ['My orders', route('orders.index')],
                        ['Quotations', route('quotations.index')],
                        ['Support & returns', route('support.index')],
                        ['Notifications', route('notifications.index')],
                    ].map(([label, href]) => (
                        <Link key={href} href={href} className="rounded-2xl bg-white p-4 text-sm font-semibold hover:shadow-md">
                            {label} →
                        </Link>
                    ))}
                </div>

                <div className="mt-6 grid gap-6 lg:grid-cols-3">
                    <section className="rounded-3xl bg-white p-6 lg:col-span-2">
                        <div className="flex items-center justify-between">
                            <h2 className="font-display flex items-center gap-2 text-xl font-bold uppercase">
                                <FileText className="text-brand-600 size-5" /> My quotation requests
                            </h2>
                            <Link href={route('rfq.create')} className="text-sm font-semibold hover:underline">
                                New RFQ
                            </Link>
                        </div>
                        {rfqs.length === 0 ? (
                            <p className="text-muted-foreground mt-6 text-sm">No RFQs yet.</p>
                        ) : (
                            <ul className="mt-4 divide-y">
                                {rfqs.map((r) => (
                                    <li key={r.id} className="flex items-center justify-between gap-4 py-3 text-sm">
                                        <div>
                                            <p className="font-semibold">{r.reference}</p>
                                            <p className="text-muted-foreground text-xs">
                                                {r.items.map((i) => `${i.quantity}× ${i.description}`).join(', ')}
                                            </p>
                                        </div>
                                        <span className="bg-canvas rounded-full px-3 py-1 text-xs font-medium">{r.status_label}</span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="rounded-3xl bg-white p-6">
                        <h2 className="font-display flex items-center gap-2 text-xl font-bold uppercase">
                            <MapPin className="text-brand-600 size-5" /> Addresses
                        </h2>
                        {addresses.length === 0 ? (
                            <p className="text-muted-foreground mt-6 text-sm">No saved addresses yet.</p>
                        ) : (
                            <ul className="mt-4 space-y-3">
                                {addresses.map((a) => (
                                    <li key={a.id} className="bg-canvas rounded-2xl p-4 text-sm">
                                        <p className="font-semibold">
                                            {a.label ?? 'Address'} {a.is_default && <span className="text-brand-600 text-xs">· Default</span>}
                                        </p>
                                        <p className="text-muted-foreground">
                                            {a.recipient_name}, {a.line1}, {a.city}, {a.state}
                                        </p>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>

                    <section className="bg-ink rounded-3xl p-6 text-white lg:col-span-3">
                        <div className="flex items-center justify-between">
                            <h2 className="font-display flex items-center gap-2 text-xl font-bold uppercase">
                                <ShoppingBag className="text-brand size-5" /> Recent orders
                            </h2>
                            <Link href={route('orders.index')} className="text-sm text-white/70 hover:text-white">
                                View all
                            </Link>
                        </div>
                        {orders.length === 0 ? (
                            <p className="mt-2 text-sm text-white/60">No orders yet.</p>
                        ) : (
                            <ul className="mt-4 divide-y divide-white/10">
                                {orders.map((o) => (
                                    <li key={o.id}>
                                        <Link href={route('orders.show', o.id)} className="flex items-center justify-between gap-4 py-3 text-sm hover:text-brand">
                                            <span className="font-semibold">{o.reference}</span>
                                            <span className="text-white/60">{o.status_label}</span>
                                            <span className="font-semibold">{formatMoney(o.total, o.currency)}</span>
                                        </Link>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </section>
                </div>
            </div>
        </StoreLayout>
    );
}
