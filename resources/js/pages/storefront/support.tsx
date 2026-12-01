import InputError from '@/components/input-error';
import { OrderStatusPill } from '@/components/store/order-status';
import StoreLayout from '@/layouts/store-layout';
import { cn } from '@/lib/utils';
import { Link, useForm } from '@inertiajs/react';
import { ChevronRight, LifeBuoy, RotateCcw, Wrench } from 'lucide-react';

interface Case {
    id: string;
    reference: string;
    type: string;
    type_label: string;
    status: string;
    status_label: string;
    subject: string;
    order_reference: string | null;
    updated_at: string;
}
interface Props {
    cases: Case[];
    orders: { id: string; reference: string; delivered: string | null; items: { id: string; label: string }[] }[];
    returnWindowDays: number;
    prefill: { type?: string; order_id?: string };
}

const TYPES = [
    { value: 'SUPPORT', label: 'General support', icon: LifeBuoy, help: 'Questions about products, orders or installation.' },
    { value: 'WARRANTY', label: 'Warranty claim', icon: Wrench, help: 'A delivered item stopped working within its warranty.' },
    { value: 'RETURN', label: 'Return / refund', icon: RotateCcw, help: '' },
];

export default function Support({ cases, orders, returnWindowDays, prefill }: Props) {
    const form = useForm({ type: prefill.type ?? 'SUPPORT', order_id: prefill.order_id ?? '', order_item_id: '', subject: '', message: '' });
    const order = orders.find((o) => o.id === form.data.order_id);
    const needsItem = form.data.type !== 'SUPPORT';
    const errors = form.errors as Record<string, string>;

    return (
        <StoreLayout title="Support">
            <div className="mx-auto grid max-w-6xl gap-8 px-4 pt-10 sm:px-6 lg:grid-cols-[1.2fr_1fr]">
                <section>
                    <p className="eyebrow">We're here to help</p>
                    <h1 className="font-display mt-1 text-5xl font-bold uppercase">Support & returns</h1>
                    <form
                        className="mt-6 space-y-4 rounded-3xl bg-white p-6"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.transform((d) => ({ ...d, order_id: d.order_id || null, order_item_id: d.order_item_id || null }));
                            form.post(route('support.store'));
                        }}
                    >
                        <div className="grid gap-2 sm:grid-cols-3">
                            {TYPES.map((t) => (
                                <label key={t.value} className={cn('cursor-pointer rounded-2xl border-2 p-3 text-sm', form.data.type === t.value ? 'border-ink' : 'bg-canvas border-transparent')}>
                                    <input type="radio" className="sr-only" checked={form.data.type === t.value} onChange={() => form.setData('type', t.value)} />
                                    <t.icon className="mb-1 size-4" />
                                    <span className="font-semibold">{t.label}</span>
                                    <span className="text-muted-foreground block text-xs">{t.value === 'RETURN' ? `Within ${returnWindowDays} days of delivery.` : t.help}</span>
                                </label>
                            ))}
                        </div>
                        <label className="block">
                            <span className="mb-1.5 block text-xs font-medium text-neutral-600">Order {needsItem ? '' : '(optional)'}</span>
                            <select className="input" value={form.data.order_id} onChange={(e) => form.setData((d) => ({ ...d, order_id: e.target.value, order_item_id: '' }))} required={needsItem}>
                                <option value="">{needsItem ? 'Select an order' : 'Not about a specific order'}</option>
                                {orders.map((o) => (
                                    <option key={o.id} value={o.id}>
                                        {o.reference}
                                        {o.delivered ? ` · delivered ${o.delivered}` : ' · not yet delivered'}
                                    </option>
                                ))}
                            </select>
                        </label>
                        {needsItem && order && (
                            <label className="block">
                                <span className="mb-1.5 block text-xs font-medium text-neutral-600">Item</span>
                                <select className="input" value={form.data.order_item_id} onChange={(e) => form.setData('order_item_id', e.target.value)} required>
                                    <option value="">Select the item</option>
                                    {order.items.map((i) => (
                                        <option key={i.id} value={i.id}>
                                            {i.label}
                                        </option>
                                    ))}
                                </select>
                            </label>
                        )}
                        <label className="block">
                            <span className="mb-1.5 block text-xs font-medium text-neutral-600">Subject</span>
                            <input className="input" value={form.data.subject} onChange={(e) => form.setData('subject', e.target.value)} required />
                        </label>
                        <label className="block">
                            <span className="mb-1.5 block text-xs font-medium text-neutral-600">Describe the issue</span>
                            <textarea rows={5} className="input h-auto py-2" value={form.data.message} onChange={(e) => form.setData('message', e.target.value)} required />
                        </label>
                        <InputError message={errors.order_item_id ?? errors.type ?? errors.order_id} />
                        <button disabled={form.processing} className="bg-ink h-12 w-full rounded-full text-sm font-semibold text-white disabled:opacity-50">
                            Submit request
                        </button>
                    </form>
                </section>
                <section>
                    <h2 className="font-display mt-2 text-2xl font-bold uppercase lg:mt-16">Your requests</h2>
                    <ul className="mt-4 space-y-2">
                        {cases.length === 0 && <li className="text-muted-foreground text-sm">No requests yet.</li>}
                        {cases.map((c) => (
                            <li key={c.id}>
                                <Link href={route('support.show', c.id)} className="flex items-center gap-3 rounded-2xl bg-white p-4 hover:shadow-md">
                                    <div className="min-w-0 flex-1">
                                        <p className="truncate font-semibold">{c.subject}</p>
                                        <p className="text-muted-foreground text-xs">
                                            {c.reference} · {c.type_label}
                                            {c.order_reference && ` · ${c.order_reference}`}
                                        </p>
                                    </div>
                                    <OrderStatusPill status={['RESOLVED', 'CLOSED'].includes(c.status) ? 'DELIVERED' : c.status === 'REJECTED' ? 'FAILED' : c.status === 'AWAITING_CUSTOMER' ? 'PENDING' : 'PROCESSING'} label={c.status_label} />
                                    <ChevronRight className="size-4 text-neutral-400" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                </section>
            </div>
        </StoreLayout>
    );
}
