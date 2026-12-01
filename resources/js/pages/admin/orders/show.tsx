import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import InputError from '@/components/input-error';
import { formatMoney, humanize } from '@/lib/format';
import { useIdempotencyKey } from '@/lib/idempotency';
import type { SharedData } from '@/types';
import { router, useForm, usePage } from '@inertiajs/react';
import { RefreshCw, ShieldAlert } from 'lucide-react';
import { useState } from 'react';

interface FulfillmentRow {
    id: string;
    reference: string;
    status: string;
    source: string;
    supplier: string | null;
    carrier: string | null;
    tracking_number: string | null;
    notes: string | null;
    assigned_to: string | null;
    assignee: string | null;
    shipped_at: string | null;
    delivered_at: string | null;
    next: string[];
    items: string[];
}

interface OrderData {
    id: string;
    reference: string;
    status: string;
    payment_status: string;
    currency: string;
    subtotal: string;
    delivery_fee: string;
    total: string;
    refunded_total: string;
    refundable: string;
    requires_compliance_check: boolean;
    shipping_address: Record<string, string | null>;
    contact_email: string;
    contact_phone: string | null;
    customer_notes: string | null;
    customer: { id: string; name: string; email: string; phone: string | null };
    placed_at: string;
    reserved_until: string | null;
    can_cancel: boolean;
    items: {
        id: string;
        sku: string;
        name: string;
        quantity: number;
        unit_price: string;
        line_total: string;
        source: string;
        regulatory_class: string;
        fulfillment: string | null;
    }[];
    fulfillments: FulfillmentRow[];
    payments: {
        id: string;
        reference: string;
        provider: string;
        status: string;
        amount: string;
        channel: string | null;
        gateway_reference: string | null;
        failure_reason: string | null;
        is_duplicate: boolean;
        created_at: string;
        verified_at: string | null;
    }[];
    refunds: { id: string; amount: string; reason: string; status: string; by: string; at: string }[];
    history: { id: string; from: string | null; to: string; source: string; actor: string | null; note: string | null; at: string }[];
}

export default function OrderShow({ order, staff }: { order: OrderData; staff: { id: string; name: string }[] }) {
    const { auth } = usePage<SharedData>().props;
    const can = (p: string) => auth.permissions.includes(p);
    const fmt = (v: string) => formatMoney(v, order.currency);
    const [cancelling, setCancelling] = useState(false);
    const cancel = useForm({ reason: '' });
    const refund = useForm({ amount: order.refundable, reason: '' });
    const refundKey = useIdempotencyKey();

    return (
        <AdminPage
            title={order.reference}
            breadcrumbs={[
                { title: 'Orders', href: route('admin.orders.index') },
                { title: order.reference, href: '#' },
            ]}
            actions={
                <div className="flex flex-wrap items-center gap-2">
                    <StatusPill value={order.status} />
                    <StatusPill value={order.payment_status} />
                </div>
            }
        >
            {order.requires_compliance_check && (
                <div className="flex gap-2 rounded-xl border border-amber-200 bg-amber-50 p-3 text-sm text-amber-900">
                    <ShieldAlert className="size-4 shrink-0" /> Contains regulated items — verify the buyer's End-User Certificate / licence before
                    marking ready for dispatch.
                </div>
            )}

            <div className="grid gap-6 xl:grid-cols-[1fr_380px]">
                <div className="space-y-6">
                    <Panel title="Items">
                        <table className="w-full text-sm">
                            <thead className="text-muted-foreground text-left text-xs">
                                <tr>
                                    <th className="pb-2 font-medium">Product</th>
                                    <th className="pb-2 font-medium">Source</th>
                                    <th className="pb-2 text-right font-medium">Qty</th>
                                    <th className="pb-2 text-right font-medium">Total</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {order.items.map((i) => (
                                    <tr key={i.id}>
                                        <td className="py-2">
                                            {i.name}
                                            <p className="text-muted-foreground text-xs">
                                                {i.sku} · {fmt(i.unit_price)}{' '}
                                                {i.regulatory_class !== 'STANDARD' && <StatusPill value={i.regulatory_class} className="ml-1" />}
                                            </p>
                                        </td>
                                        <td className="text-muted-foreground py-2 text-xs">
                                            {i.source === 'NEMTEK_OWNED' ? 'NEMTEK stock' : 'Third-party'}
                                            {i.fulfillment && <span className="block">{i.fulfillment}</span>}
                                        </td>
                                        <td className="py-2 text-right tabular-nums">{i.quantity}</td>
                                        <td className="py-2 text-right tabular-nums">{fmt(i.line_total)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                        <dl className="mt-4 ml-auto max-w-xs space-y-1 border-t pt-3 text-sm">
                            <Line label="Subtotal" value={fmt(order.subtotal)} />
                            <Line label="Delivery" value={fmt(order.delivery_fee)} />
                            {Number(order.refunded_total) > 0 && <Line label="Refunded" value={`− ${fmt(order.refunded_total)}`} />}
                            <Line label="Total" value={fmt(order.total)} bold />
                        </dl>
                    </Panel>

                    <Panel title="Fulfillment tasks">
                        {order.fulfillments.length === 0 ? (
                            <p className="text-muted-foreground text-sm">Fulfillment tasks are created automatically once payment is confirmed.</p>
                        ) : (
                            <div className="space-y-4">
                                {order.fulfillments.map((f) => (
                                    <FulfillmentCard
                                        key={f.id}
                                        f={f}
                                        staff={staff}
                                        editable={can('orders.manage')}
                                        regulated={order.requires_compliance_check}
                                    />
                                ))}
                            </div>
                        )}
                    </Panel>

                    <Panel title="Status history">
                        <ol className="space-y-2 text-sm">
                            {order.history.map((h) => (
                                <li key={h.id} className="flex flex-wrap items-baseline justify-between gap-2">
                                    <span>
                                        {h.from && <span className="text-muted-foreground">{humanize(h.from)} → </span>}
                                        <strong>{humanize(h.to)}</strong>
                                        {h.note && <span className="text-muted-foreground"> — {h.note}</span>}
                                    </span>
                                    <span className="text-muted-foreground text-xs">
                                        {h.actor ?? (h.source === 'gateway' ? 'Payment gateway' : 'System')} · {h.at}
                                    </span>
                                </li>
                            ))}
                        </ol>
                    </Panel>
                </div>

                <div className="space-y-6">
                    <Panel title="Customer">
                        <p className="text-sm font-medium">{order.customer.name}</p>
                        <p className="text-muted-foreground text-xs">
                            {order.contact_email} · {order.contact_phone}
                        </p>
                        <p className="mt-3 text-sm">
                            {order.shipping_address.recipient_name}
                            <br />
                            {order.shipping_address.line1}
                            {order.shipping_address.line2 && `, ${order.shipping_address.line2}`}
                            <br />
                            {order.shipping_address.city}, {order.shipping_address.state}
                        </p>
                        {order.customer_notes && <p className="bg-muted mt-3 rounded-lg p-2 text-xs">“{order.customer_notes}”</p>}
                        <p className="text-muted-foreground mt-3 text-xs">
                            Placed {order.placed_at}
                            {order.reserved_until && ` · stock held until ${order.reserved_until}`}
                        </p>
                    </Panel>

                    <Panel title="Payments">
                        {order.payments.length === 0 && <p className="text-muted-foreground text-sm">No payment attempts yet.</p>}
                        <ul className="space-y-3 text-sm">
                            {order.payments.map((p) => (
                                <li key={p.id} className="rounded-lg border p-3">
                                    <div className="flex items-center justify-between gap-2">
                                        <span className="font-medium">{fmt(p.amount)}</span>
                                        <span className="flex items-center gap-1">
                                            {p.is_duplicate && <StatusPill value="DUPLICATE" />}
                                            <StatusPill value={p.status} />
                                        </span>
                                    </div>
                                    {p.is_duplicate && (
                                        <p className="mt-1 text-xs text-amber-700">
                                            Second payment for an already-paid order. It is refunded automatically; check the refund below.
                                        </p>
                                    )}
                                    <p className="text-muted-foreground mt-1 text-xs break-all">
                                        {p.provider} · {p.reference}
                                        {p.gateway_reference && ` · gw ${p.gateway_reference}`}
                                        {p.channel && ` · ${p.channel}`}
                                    </p>
                                    {p.failure_reason && <p className="mt-1 text-xs text-red-600">{p.failure_reason}</p>}
                                    <p className="text-muted-foreground text-xs">
                                        {p.created_at}
                                        {p.verified_at && ` · verified ${p.verified_at}`}
                                    </p>
                                    {p.status === 'PENDING' && can('payments.view') && (
                                        <button
                                            onClick={() => router.post(route('admin.payments.verify', p.id), {}, { preserveScroll: true })}
                                            className="mt-2 inline-flex items-center gap-1 text-xs font-semibold"
                                        >
                                            <RefreshCw className="size-3" /> Re-verify with gateway
                                        </button>
                                    )}
                                </li>
                            ))}
                        </ul>
                    </Panel>

                    {can('refunds.manage') && (Number(order.refundable) > 0 || order.refunds.length > 0) && (
                        <Panel title="Refunds">
                            <ul className="mb-3 space-y-2 text-xs">
                                {order.refunds.map((r) => (
                                    <li key={r.id} className="flex justify-between gap-2">
                                        <span>
                                            {fmt(r.amount)} — {r.reason}
                                            <span className="text-muted-foreground block">
                                                {r.by} · {r.at}
                                            </span>
                                        </span>
                                        <StatusPill value={r.status} />
                                    </li>
                                ))}
                            </ul>
                            {Number(order.refundable) > 0 && (
                                <form
                                    className="space-y-2"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        if (!confirm(`Refund ${fmt(refund.data.amount)} to the customer?`)) return;
                                        refund.transform((d) => ({ ...d, idempotency_key: refundKey.key }));
                                        refund.post(route('admin.orders.refund', order.id), {
                                            preserveScroll: true,
                                            onSuccess: refundKey.renew,
                                            onError: refundKey.renew,
                                        });
                                    }}
                                >
                                    <label className="text-muted-foreground block text-xs">
                                        Amount (max {fmt(order.refundable)})
                                        <input
                                            className="input mt-1"
                                            inputMode="decimal"
                                            value={refund.data.amount}
                                            onChange={(e) => refund.setData('amount', e.target.value)}
                                        />
                                    </label>
                                    <input
                                        className="input"
                                        placeholder="Reason"
                                        value={refund.data.reason}
                                        onChange={(e) => refund.setData('reason', e.target.value)}
                                        required
                                        minLength={5}
                                    />
                                    <InputError message={refund.errors.amount ?? refund.errors.reason} />
                                    <button
                                        disabled={refund.processing}
                                        className="w-full rounded-lg border border-red-300 px-4 py-2 text-sm font-semibold text-red-700 disabled:opacity-50"
                                    >
                                        Issue refund
                                    </button>
                                </form>
                            )}
                        </Panel>
                    )}

                    {can('orders.manage') && order.can_cancel && (
                        <Panel title="Cancel order">
                            {cancelling ? (
                                <form
                                    className="space-y-2"
                                    onSubmit={(e) => {
                                        e.preventDefault();
                                        cancel.post(route('admin.orders.cancel', order.id), { preserveScroll: true });
                                    }}
                                >
                                    <textarea
                                        className="input h-auto py-2"
                                        rows={2}
                                        placeholder="Reason (required)"
                                        value={cancel.data.reason}
                                        onChange={(e) => cancel.setData('reason', e.target.value)}
                                        required
                                        minLength={5}
                                    />
                                    <InputError message={cancel.errors.reason} />
                                    <p className="text-muted-foreground text-xs">
                                        Releases reserved stock and returns consumed stock. Captured payments must then be refunded by Finance.
                                    </p>
                                    <div className="flex gap-2">
                                        <button
                                            type="button"
                                            onClick={() => setCancelling(false)}
                                            className="flex-1 rounded-lg border px-3 py-2 text-sm"
                                        >
                                            Back
                                        </button>
                                        <button
                                            disabled={cancel.processing}
                                            className="flex-1 rounded-lg bg-red-600 px-3 py-2 text-sm font-semibold text-white"
                                        >
                                            Cancel order
                                        </button>
                                    </div>
                                </form>
                            ) : (
                                <button onClick={() => setCancelling(true)} className="w-full rounded-lg border px-4 py-2 text-sm">
                                    Cancel this order…
                                </button>
                            )}
                        </Panel>
                    )}
                </div>
            </div>
        </AdminPage>
    );
}

function FulfillmentCard({
    f,
    staff,
    editable,
    regulated,
}: {
    f: FulfillmentRow;
    staff: { id: string; name: string }[];
    editable: boolean;
    regulated: boolean;
}) {
    const form = useForm<{
        status: string;
        carrier: string;
        tracking_number: string;
        notes: string;
        assigned_to: string;
        compliance_confirmed: boolean;
    }>({
        status: '',
        carrier: f.carrier ?? '',
        tracking_number: f.tracking_number ?? '',
        notes: f.notes ?? '',
        assigned_to: f.assigned_to ?? '',
        compliance_confirmed: false,
    });
    const needsCompliance = regulated && form.data.status === 'READY_FOR_DISPATCH';

    return (
        <div className="rounded-lg border p-4">
            <div className="flex flex-wrap items-center justify-between gap-2">
                <p className="font-medium">
                    {f.reference}{' '}
                    <span className="text-muted-foreground text-xs font-normal">
                        · {f.source === 'NEMTEK_OWNED' ? 'NEMTEK warehouse' : `Supplier: ${f.supplier ?? 'third-party'}`}
                    </span>
                </p>
                <StatusPill value={f.status} />
            </div>
            <p className="text-muted-foreground mt-1 text-xs">{f.items.join(' · ')}</p>
            {(f.shipped_at || f.delivered_at) && (
                <p className="text-muted-foreground mt-1 text-xs">
                    {f.shipped_at && `Shipped ${f.shipped_at}`} {f.delivered_at && `· Delivered ${f.delivered_at}`}
                </p>
            )}

            {editable && f.next.length > 0 && (
                <form
                    className="mt-3 grid gap-2 sm:grid-cols-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.transform((d) => ({ ...d, status: d.status || undefined, assigned_to: d.assigned_to || undefined }));
                        form.patch(route('admin.fulfillments.update', f.id), { preserveScroll: true, onSuccess: () => form.setData('status', '') });
                    }}
                >
                    <select
                        className="input"
                        value={form.data.status}
                        onChange={(e) => form.setData('status', e.target.value)}
                        aria-label="Next status"
                    >
                        <option value="">Keep status ({humanize(f.status)})</option>
                        {f.next.map((s) => (
                            <option key={s} value={s}>
                                → {humanize(s)}
                            </option>
                        ))}
                    </select>
                    <select
                        className="input"
                        value={form.data.assigned_to}
                        onChange={(e) => form.setData('assigned_to', e.target.value)}
                        aria-label="Assignee"
                    >
                        <option value="">Unassigned</option>
                        {staff.map((s) => (
                            <option key={s.id} value={s.id}>
                                {s.name}
                            </option>
                        ))}
                    </select>
                    <input
                        className="input"
                        placeholder="Carrier (e.g. GIG Logistics)"
                        value={form.data.carrier}
                        onChange={(e) => form.setData('carrier', e.target.value)}
                    />
                    <input
                        className="input"
                        placeholder="Tracking number"
                        value={form.data.tracking_number}
                        onChange={(e) => form.setData('tracking_number', e.target.value)}
                    />
                    <input
                        className="input sm:col-span-2"
                        placeholder="Internal notes"
                        value={form.data.notes}
                        onChange={(e) => form.setData('notes', e.target.value)}
                    />
                    {needsCompliance && (
                        <label className="flex items-center gap-2 text-xs sm:col-span-2">
                            <input
                                type="checkbox"
                                checked={form.data.compliance_confirmed}
                                onChange={(e) => form.setData('compliance_confirmed', e.target.checked)}
                            />
                            I confirm the buyer's End-User Certificate / licence has been verified.
                        </label>
                    )}
                    <button
                        disabled={form.processing}
                        className="bg-ink rounded-lg px-4 py-2 text-sm font-semibold text-white disabled:opacity-50 sm:col-span-2"
                    >
                        Update fulfillment
                    </button>
                </form>
            )}
        </div>
    );
}

function Line({ label, value, bold }: { label: string; value: string; bold?: boolean }) {
    return (
        <div className={`flex justify-between ${bold ? 'font-semibold' : ''}`}>
            <dt className={bold ? '' : 'text-muted-foreground'}>{label}</dt>
            <dd className="tabular-nums">{value}</dd>
        </div>
    );
}
