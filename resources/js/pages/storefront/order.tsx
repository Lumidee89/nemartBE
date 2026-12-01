import { OrderStatusPill } from '@/components/store/order-status';
import { ProductVisual } from '@/components/store/product-visual';
import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import { useIdempotencyKey } from '@/lib/idempotency';
import { cn } from '@/lib/utils';
import type { OrderSummary } from '@/types';
import { Link, router } from '@inertiajs/react';
import { Check, CreditCard, PackageCheck, ShieldAlert, Timer, Truck, X } from 'lucide-react';
import { useEffect, useState } from 'react';

const STEPS = ['PAYMENT_CONFIRMED', 'PROCESSING', 'READY_FOR_DISPATCH', 'SHIPPED', 'DELIVERED'];
const STEP_LABEL: Record<string, string> = {
    PAYMENT_CONFIRMED: 'Paid',
    PROCESSING: 'Processing',
    READY_FOR_DISPATCH: 'Ready',
    SHIPPED: 'Shipped',
    DELIVERED: 'Delivered',
};

export default function OrderPage({ order }: { order: OrderSummary }) {
    const payKey = useIdempotencyKey();
    const [paying, setPaying] = useState(false);
    const remaining = useCountdown(order.can_pay ? order.reserved_until : null);
    const reached = new Set((order.timeline ?? []).map((t) => (t.status === 'PROCUREMENT_PENDING' ? 'PROCESSING' : t.status)));
    const ended = order.status === 'CANCELLED' || order.status === 'REFUNDED';
    const fmt = (v: string) => formatMoney(v, order.currency);

    return (
        <StoreLayout title={`Order ${order.reference}`}>
            <div className="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
                <nav className="text-muted-foreground text-xs">
                    <Link href={route('orders.index')}>My orders</Link> / <span className="text-ink">{order.reference}</span>
                </nav>
                <div className="mt-3 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <h1 className="font-display text-4xl font-bold uppercase sm:text-5xl">{order.reference}</h1>
                        <p className="text-muted-foreground text-sm">
                            Placed {new Date(order.placed_at).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short' })}
                        </p>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <OrderStatusPill status={order.status} label={`Order: ${order.status_label}`} />
                        <OrderStatusPill status={order.payment_status} label={`Payment: ${order.payment_status_label}`} />
                    </div>
                </div>

                {order.can_pay && (
                    <div className="bg-ink mt-6 flex flex-wrap items-center gap-4 rounded-3xl p-5 text-white">
                        <Timer className="text-brand size-6" />
                        <div className="flex-1">
                            <p className="font-semibold">Awaiting payment</p>
                            <p className="text-sm text-white/60">
                                {remaining ? `Your items are reserved for ${remaining}.` : 'Your reservation is about to expire.'}
                            </p>
                        </div>
                        <button
                            disabled={paying}
                            onClick={() =>
                                router.post(
                                    route('orders.pay', order.id),
                                    { idempotency_key: payKey.key },
                                    {
                                        onStart: () => setPaying(true),
                                        onFinish: () => setPaying(false),
                                        onSuccess: payKey.renew,
                                        onError: payKey.renew,
                                    },
                                )
                            }
                            className="bg-brand text-ink inline-flex items-center gap-2 rounded-full px-5 py-2.5 text-sm font-semibold disabled:opacity-60"
                        >
                            <CreditCard className="size-4" /> Pay {fmt(order.total)}
                        </button>
                        {order.can_cancel && (
                            <button
                                onClick={() => confirm('Cancel this order?') && router.post(route('orders.cancel', order.id))}
                                className="inline-flex items-center gap-1 rounded-full px-4 py-2.5 text-sm text-white/70 hover:text-white"
                            >
                                <X className="size-4" /> Cancel
                            </button>
                        )}
                    </div>
                )}

                {!order.can_pay && !ended && order.status !== 'PENDING_PAYMENT' && (
                    <ol className="mt-8 grid grid-cols-5 gap-2 rounded-3xl bg-white p-5">
                        {STEPS.map((s) => {
                            const done = reached.has(s);
                            return (
                                <li key={s} className="flex flex-col items-center gap-2 text-center">
                                    <span
                                        className={cn(
                                            'flex size-9 items-center justify-center rounded-full',
                                            done ? 'bg-brand text-white' : 'bg-canvas text-neutral-400',
                                        )}
                                    >
                                        {done ? <Check className="size-4" /> : <span className="size-2 rounded-full bg-current" />}
                                    </span>
                                    <span className={cn('text-xs', done ? 'font-semibold' : 'text-neutral-400')}>{STEP_LABEL[s]}</span>
                                </li>
                            );
                        })}
                    </ol>
                )}

                {order.status === 'DELIVERED' && (
                    <p className="mt-6 text-sm">
                        Problem with an item?{' '}
                        <Link href={route('support.index', { type: 'RETURN', order_id: order.id })} className="font-semibold underline">
                            Request a return
                        </Link>{' '}
                        or{' '}
                        <Link href={route('support.index', { type: 'WARRANTY', order_id: order.id })} className="font-semibold underline">
                            make a warranty claim
                        </Link>
                        .
                    </p>
                )}

                {order.requires_compliance_check && !ended && (
                    <div className="mt-6 flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <ShieldAlert className="mt-0.5 size-5 shrink-0" />
                        <p>
                            This order contains regulated items. Our compliance team will verify your End-User Certificate / licence before dispatch.
                        </p>
                    </div>
                )}

                <div className="mt-8 grid gap-6 lg:grid-cols-[1fr_360px]">
                    <div className="space-y-6">
                        <section className="rounded-3xl bg-white p-6">
                            <h2 className="font-display text-xl font-bold uppercase">Items</h2>
                            <ul className="mt-4 divide-y">
                                {order.items?.map((i) => (
                                    <li key={i.id} className="flex items-center gap-4 py-3">
                                        <span className="bg-canvas size-16 shrink-0 rounded-xl p-1.5">
                                            <ProductVisual src={i.image} alt={i.name} categorySlug={i.category_slug} size="sm" />
                                        </span>
                                        <div className="min-w-0 flex-1">
                                            {i.slug ? (
                                                <Link href={route('products.show', i.slug)} className="font-medium hover:underline">
                                                    {i.name}
                                                </Link>
                                            ) : (
                                                <p className="font-medium">{i.name}</p>
                                            )}
                                            <p className="text-muted-foreground text-xs">
                                                SKU {i.sku} · {fmt(i.unit_price)} × {i.quantity}
                                            </p>
                                        </div>
                                        <p className="font-semibold">{fmt(i.line_total)}</p>
                                    </li>
                                ))}
                            </ul>
                        </section>

                        {(order.shipments?.length ?? 0) > 0 && (
                            <section className="rounded-3xl bg-white p-6">
                                <h2 className="font-display flex items-center gap-2 text-xl font-bold uppercase">
                                    <Truck className="text-brand-600 size-5" /> Delivery
                                </h2>
                                <ul className="mt-4 space-y-3">
                                    {order.shipments!.map((s) => (
                                        <li
                                            key={s.id}
                                            className="bg-canvas flex flex-wrap items-center justify-between gap-3 rounded-2xl p-4 text-sm"
                                        >
                                            <div>
                                                <p className="font-semibold">Shipment {s.reference.split('-').pop()}</p>
                                                <p className="text-muted-foreground text-xs">
                                                    {s.carrier
                                                        ? `${s.carrier}${s.tracking_number ? ` · Tracking ${s.tracking_number}` : ''}`
                                                        : 'Carrier assigned at dispatch'}
                                                </p>
                                            </div>
                                            <OrderStatusPill
                                                status={s.status === 'DELIVERED' || s.status === 'SHIPPED' ? s.status : 'PROCESSING'}
                                                label={s.status_label}
                                            />
                                        </li>
                                    ))}
                                </ul>
                            </section>
                        )}
                    </div>

                    <aside className="space-y-6">
                        <section className="rounded-3xl bg-white p-6 text-sm">
                            <h2 className="font-display text-xl font-bold uppercase">Summary</h2>
                            <dl className="mt-4 space-y-2">
                                <Row label="Subtotal" value={fmt(order.subtotal)} />
                                {Number(order.discount_total) > 0 && (
                                    <Row
                                        label={`Discount${order.promotion_code ? ` (${order.promotion_code})` : ''}`}
                                        value={`− ${fmt(order.discount_total)}`}
                                    />
                                )}
                                <Row label="Delivery" value={Number(order.delivery_fee) ? fmt(order.delivery_fee) : 'Free'} />
                                {Number(order.refunded_total) > 0 && <Row label="Refunded" value={`− ${fmt(order.refunded_total)}`} />}
                                <div className="flex justify-between border-t pt-3 text-base font-bold">
                                    <dt>Total</dt>
                                    <dd>{fmt(order.total)}</dd>
                                </div>
                            </dl>
                        </section>
                        <section className="rounded-3xl bg-white p-6 text-sm">
                            <h2 className="font-display flex items-center gap-2 text-xl font-bold uppercase">
                                <PackageCheck className="text-brand-600 size-5" /> Ship to
                            </h2>
                            <p className="mt-3">
                                {order.shipping_address.recipient_name}
                                <br />
                                {order.shipping_address.line1}
                                {order.shipping_address.line2 && `, ${order.shipping_address.line2}`}
                                <br />
                                {order.shipping_address.city}, {order.shipping_address.state}
                                <br />
                                <span className="text-muted-foreground">{order.shipping_address.phone}</span>
                            </p>
                        </section>
                        {(order.timeline?.length ?? 0) > 0 && (
                            <section className="rounded-3xl bg-white p-6 text-sm">
                                <h2 className="font-display text-xl font-bold uppercase">History</h2>
                                <ol className="mt-3 space-y-2">
                                    {order.timeline!.map((t, i) => (
                                        <li key={i} className="flex justify-between gap-3">
                                            <span>{t.label}</span>
                                            <span className="text-muted-foreground text-xs">
                                                {new Date(t.at).toLocaleString('en-NG', { dateStyle: 'short', timeStyle: 'short' })}
                                            </span>
                                        </li>
                                    ))}
                                </ol>
                            </section>
                        )}
                    </aside>
                </div>
            </div>
        </StoreLayout>
    );
}

function Row({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex justify-between">
            <dt className="text-muted-foreground">{label}</dt>
            <dd>{value}</dd>
        </div>
    );
}

function useCountdown(until: string | null) {
    const [now, setNow] = useState(() => Date.now());
    useEffect(() => {
        if (!until) return;
        const t = setInterval(() => setNow(Date.now()), 1000);
        return () => clearInterval(t);
    }, [until]);
    if (!until) return null;
    const ms = new Date(until).getTime() - now;
    if (ms <= 0) return null;
    const m = Math.floor(ms / 60000);
    const s = Math.floor((ms % 60000) / 1000);
    return `${m}:${String(s).padStart(2, '0')}`;
}
