import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import { useIdempotencyKey } from '@/lib/idempotency';
import { cn } from '@/lib/utils';
import type { Address } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import type { Quote } from './quotations';

export default function QuotationPage({ quotation: q, addresses }: { quotation: Quote; addresses: Address[] }) {
    const form = useForm({ address_id: addresses.find((a) => a.is_default)?.id ?? addresses[0]?.id ?? '' });
    const idem = useIdempotencyKey();
    const fmt = (v: string) => formatMoney(v, q.currency);

    return (
        <StoreLayout title={`Quotation ${q.reference}`}>
            <div className="mx-auto grid max-w-6xl gap-8 px-4 pt-10 sm:px-6 lg:grid-cols-[1fr_360px]">
                <div className="space-y-6">
                    <div>
                        <nav className="text-muted-foreground text-xs">
                            <Link href={route('quotations.index')}>Quotations</Link> / {q.reference}
                        </nav>
                        <h1 className="font-display mt-2 text-4xl font-bold uppercase">Quotation {q.reference}</h1>
                        <p className="text-muted-foreground text-sm">
                            For RFQ {q.rfq_reference} · {q.status_label}
                            {q.valid_until && ` · valid until ${q.valid_until}`}
                        </p>
                    </div>
                    {q.notes && <p className="rounded-2xl bg-white p-5 text-sm whitespace-pre-line">{q.notes}</p>}
                    <div className="overflow-x-auto rounded-3xl bg-white">
                        <table className="w-full min-w-[560px] text-sm">
                            <thead className="text-muted-foreground border-b text-left text-xs">
                                <tr>
                                    <th className="p-4 font-medium">Item</th>
                                    <th className="p-4 text-right font-medium">Qty</th>
                                    <th className="p-4 text-right font-medium">Unit price</th>
                                    <th className="p-4 text-right font-medium">Total</th>
                                </tr>
                            </thead>
                            <tbody className="divide-y">
                                {q.items?.map((i, idx) => (
                                    <tr key={idx}>
                                        <td className="p-4">
                                            {i.description}
                                            {i.lead_time_days !== null && (
                                                <span className="text-muted-foreground block text-xs">Lead time ~{i.lead_time_days} days</span>
                                            )}
                                        </td>
                                        <td className="p-4 text-right tabular-nums">{i.quantity}</td>
                                        <td className="p-4 text-right tabular-nums">{fmt(i.unit_price)}</td>
                                        <td className="p-4 text-right tabular-nums">{fmt(i.line_total)}</td>
                                    </tr>
                                ))}
                            </tbody>
                        </table>
                    </div>
                    {q.terms && (
                        <div className="text-muted-foreground text-xs whitespace-pre-line">
                            <p className="text-ink mb-1 font-semibold">Terms</p>
                            {q.terms}
                        </div>
                    )}
                </div>

                <aside className="bg-ink h-fit rounded-3xl p-6 text-white lg:sticky lg:top-24">
                    <dl className="space-y-2 text-sm">
                        <div className="flex justify-between">
                            <dt className="text-white/60">Subtotal</dt>
                            <dd>{fmt(q.subtotal)}</dd>
                        </div>
                        <div className="flex justify-between">
                            <dt className="text-white/60">Delivery</dt>
                            <dd>{Number(q.delivery_fee) ? fmt(q.delivery_fee) : 'Included'}</dd>
                        </div>
                    </dl>
                    <div className="mt-4 flex items-end justify-between border-t border-white/10 pt-4">
                        <span>Total</span>
                        <span className="text-brand text-2xl font-bold">{fmt(q.total)}</span>
                    </div>
                    {q.order_id ? (
                        <Link
                            href={route('orders.show', q.order_id)}
                            className="bg-brand text-ink mt-6 block rounded-full py-3 text-center font-semibold"
                        >
                            View order
                        </Link>
                    ) : q.can_accept ? (
                        <form
                            className="mt-6 space-y-3"
                            onSubmit={(e) => {
                                e.preventDefault();
                                form.transform((d) => ({ ...d, idempotency_key: idem.key }));
                                form.post(route('quotations.accept', q.id), { onSuccess: idem.renew, onError: idem.renew });
                            }}
                        >
                            {addresses.length === 0 ? (
                                <p className="text-xs text-amber-300">
                                    Add a delivery address in{' '}
                                    <Link href={route('checkout.show')} className="underline">
                                        checkout
                                    </Link>{' '}
                                    or your account first.
                                </p>
                            ) : (
                                <div className="space-y-2">
                                    <p className="text-xs text-white/60">Deliver to</p>
                                    {addresses.map((a) => (
                                        <label
                                            key={a.id}
                                            className={cn(
                                                'block cursor-pointer rounded-xl border p-3 text-xs',
                                                form.data.address_id === a.id ? 'border-brand' : 'border-white/10',
                                            )}
                                        >
                                            <input
                                                type="radio"
                                                className="sr-only"
                                                checked={form.data.address_id === a.id}
                                                onChange={() => form.setData('address_id', a.id)}
                                            />
                                            {a.recipient_name} — {a.line1}, {a.city}
                                        </label>
                                    ))}
                                </div>
                            )}
                            <button
                                disabled={form.processing || !form.data.address_id}
                                className="bg-brand text-ink h-12 w-full rounded-full font-semibold disabled:opacity-50"
                            >
                                Accept & proceed to payment
                            </button>
                            <button
                                type="button"
                                onClick={() => confirm('Decline this quotation?') && router.post(route('quotations.decline', q.id))}
                                className="w-full text-xs text-white/60 underline"
                            >
                                Decline quotation
                            </button>
                        </form>
                    ) : (
                        <p className="mt-6 text-sm text-white/60">
                            {q.is_expired
                                ? 'This quotation has expired. Request a new one if you still need these items.'
                                : `This quotation is ${q.status_label.toLowerCase()}.`}
                        </p>
                    )}
                </aside>
            </div>
        </StoreLayout>
    );
}
