import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import InputError from '@/components/input-error';
import { Btn, Field } from '@/components/admin/ui';
import { formatMoney } from '@/lib/format';
import type { Option } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import { Plus, Send, Trash2 } from 'lucide-react';

type Item = { product_id: string | null; description: string; quantity: number; unit_price: string; line_total?: string; lead_time_days: number | null };

interface Props {
    quotation: {
        id: string;
        reference: string;
        status: string;
        currency: string;
        subtotal: string;
        delivery_fee: string;
        total: string;
        notes: string | null;
        terms: string | null;
        valid_until: string | null;
        sent_at: string | null;
        order: { id: string; reference: string } | null;
        preparer: string | null;
        items: Item[];
        rfq: { id: string; reference: string; contact_name: string; email: string; phone: string | null; company: string | null; delivery_location: string | null; notes: string | null; needed_by: string | null; items: { description: string; quantity: number; specifications: string | null }[] };
    };
    products: (Option & { price: string })[];
}

export default function QuotationEditor({ quotation, products }: Props) {
    const draft = quotation.status === 'DRAFT';
    const form = useForm<{ delivery_fee: string; valid_until: string; notes: string; terms: string; items: Item[] }>({
        delivery_fee: quotation.delivery_fee,
        valid_until: quotation.valid_until ?? '',
        notes: quotation.notes ?? '',
        terms: quotation.terms ?? 'Prices valid until the date shown. Delivery within the quoted lead time after payment. Regulated items subject to End-User Certificate verification.',
        items: quotation.items.map((i) => ({ ...i, lead_time_days: i.lead_time_days ?? null })),
    });
    const errors = form.errors as Record<string, string>;
    const setItem = (i: number, patch: Partial<Item>) => form.setData('items', form.data.items.map((it, idx) => (idx === i ? { ...it, ...patch } : it)));
    const subtotal = form.data.items.reduce((s, i) => s + Math.round(Number(i.unit_price || 0) * 100) * i.quantity, 0) / 100;
    const total = subtotal + Number(form.data.delivery_fee || 0);

    return (
        <AdminPage
            title={`Quotation ${quotation.reference}`}
            breadcrumbs={[
                { title: 'RFQs', href: route('admin.rfqs.index') },
                { title: quotation.reference, href: '#' },
            ]}
            actions={<StatusPill value={quotation.status} />}
        >
            <div className="grid gap-6 xl:grid-cols-[1fr_340px]">
                <form
                    className="space-y-6"
                    onSubmit={(e) => {
                        e.preventDefault();
                        form.put(route('admin.quotations.update', quotation.id), { preserveScroll: true });
                    }}
                >
                    <fieldset disabled={!draft} className="space-y-6">
                        <Panel title="Line items">
                            <div className="space-y-2">
                                {form.data.items.map((it, i) => (
                                    <div key={i} className="bg-muted/40 grid gap-2 rounded-lg p-3 sm:grid-cols-[1.4fr_90px_130px_90px_auto]">
                                        <div className="space-y-1.5">
                                            <select
                                                className="input"
                                                value={it.product_id ?? ''}
                                                onChange={(e) => {
                                                    const p = products.find((x) => x.value === e.target.value);
                                                    setItem(i, { product_id: e.target.value || null, ...(p ? { unit_price: p.price } : {}) });
                                                }}
                                                aria-label="Catalogue product"
                                            >
                                                <option value="">Custom item (not in catalogue)</option>
                                                {products.map((p) => (
                                                    <option key={p.value} value={p.value}>
                                                        {p.label}
                                                    </option>
                                                ))}
                                            </select>
                                            <input className="input" placeholder="Description" value={it.description} onChange={(e) => setItem(i, { description: e.target.value })} required />
                                            <InputError message={errors[`items.${i}.description`]} />
                                        </div>
                                        <Field label="Qty">
                                            <input className="input" type="number" min={1} value={it.quantity} onChange={(e) => setItem(i, { quantity: Number(e.target.value) })} />
                                        </Field>
                                        <Field label="Unit price (₦)" error={errors[`items.${i}.unit_price`]}>
                                            <input className="input" inputMode="decimal" value={it.unit_price} onChange={(e) => setItem(i, { unit_price: e.target.value })} />
                                        </Field>
                                        <Field label="Lead (days)">
                                            <input className="input" type="number" min={0} value={it.lead_time_days ?? ''} onChange={(e) => setItem(i, { lead_time_days: e.target.value ? Number(e.target.value) : null })} />
                                        </Field>
                                        <button type="button" className="text-muted-foreground self-center hover:text-red-600" aria-label="Remove line" onClick={() => form.setData('items', form.data.items.filter((_, idx) => idx !== i))}>
                                            <Trash2 className="size-4" />
                                        </button>
                                    </div>
                                ))}
                            </div>
                            {draft && (
                                <button type="button" className="mt-3 inline-flex items-center gap-1 text-sm font-semibold" onClick={() => form.setData('items', [...form.data.items, { product_id: null, description: '', quantity: 1, unit_price: '0', lead_time_days: null }])}>
                                    <Plus className="size-4" /> Add line
                                </button>
                            )}
                            <InputError message={errors.items} />
                        </Panel>
                        <Panel title="Terms">
                            <div className="grid gap-3 sm:grid-cols-2">
                                <Field label="Delivery fee (₦)" error={errors.delivery_fee}>
                                    <input className="input" inputMode="decimal" value={form.data.delivery_fee} onChange={(e) => form.setData('delivery_fee', e.target.value)} />
                                </Field>
                                <Field label="Valid until" error={errors.valid_until}>
                                    <input className="input" type="date" value={form.data.valid_until} onChange={(e) => form.setData('valid_until', e.target.value)} required />
                                </Field>
                                <Field label="Message to customer" className="sm:col-span-2">
                                    <textarea rows={3} className="input h-auto py-2" value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                                </Field>
                                <Field label="Terms & conditions" className="sm:col-span-2">
                                    <textarea rows={3} className="input h-auto py-2" value={form.data.terms} onChange={(e) => form.setData('terms', e.target.value)} />
                                </Field>
                            </div>
                        </Panel>
                    </fieldset>
                    {draft && (
                        <div className="flex flex-wrap items-center justify-end gap-3">
                            <span className="text-muted-foreground text-sm">
                                Total <strong className="text-foreground">{formatMoney(String(total))}</strong>
                            </span>
                            <Btn variant="outline" disabled={form.processing}>
                                Save draft
                            </Btn>
                            <Btn
                                type="button"
                                variant="brand"
                                disabled={form.processing || form.isDirty || Number(quotation.total) <= 0}
                                title={form.isDirty ? 'Save your changes first' : Number(quotation.total) <= 0 ? 'Price the items and save first' : undefined}
                                onClick={() => confirm(`Send ${formatMoney(quotation.total)} quotation to ${quotation.rfq.email}?`) && router.post(route('admin.quotations.send', quotation.id), {}, { preserveScroll: true })}
                            >
                                <Send className="mr-1 inline size-4" /> Send to customer
                            </Btn>
                        </div>
                    )}
                </form>

                <div className="space-y-6">
                    <Panel title={`RFQ ${quotation.rfq.reference}`}>
                        <p className="text-sm font-medium">
                            {quotation.rfq.contact_name}
                            {quotation.rfq.company && ` · ${quotation.rfq.company}`}
                        </p>
                        <p className="text-muted-foreground text-xs">
                            {quotation.rfq.email} {quotation.rfq.phone && `· ${quotation.rfq.phone}`}
                        </p>
                        {quotation.rfq.delivery_location && <p className="mt-2 text-xs">Deliver to: {quotation.rfq.delivery_location}</p>}
                        {quotation.rfq.needed_by && <p className="text-xs">Needed by: {quotation.rfq.needed_by}</p>}
                        <ul className="mt-3 space-y-1 text-sm">
                            {quotation.rfq.items.map((i, idx) => (
                                <li key={idx}>
                                    <strong>{i.quantity}×</strong> {i.description}
                                    {i.specifications && <span className="text-muted-foreground"> — {i.specifications}</span>}
                                </li>
                            ))}
                        </ul>
                        {quotation.rfq.notes && <p className="bg-muted mt-3 rounded-lg p-2 text-xs">{quotation.rfq.notes}</p>}
                    </Panel>
                    <Panel title="Status">
                        <p className="text-sm">
                            Saved total: <strong>{formatMoney(quotation.total)}</strong>
                        </p>
                        {quotation.preparer && <p className="text-muted-foreground text-xs">Prepared by {quotation.preparer}</p>}
                        {quotation.sent_at && <p className="text-muted-foreground text-xs">Sent {quotation.sent_at}</p>}
                        {quotation.order && (
                            <Link href={route('admin.orders.show', quotation.order.id)} className="mt-2 inline-block text-sm font-semibold underline">
                                Converted to order {quotation.order.reference}
                            </Link>
                        )}
                    </Panel>
                </div>
            </div>
        </AdminPage>
    );
}
