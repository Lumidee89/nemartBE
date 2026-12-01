import InputError from '@/components/input-error';
import StoreLayout from '@/layouts/store-layout';
import { useForm } from '@inertiajs/react';
import { Plus, Trash2 } from 'lucide-react';
import { FormEvent } from 'react';

type Item = {
    product_id: string | null;
    description: string;
    quantity: number;
    specifications: string;
}

interface Props {
    prefill: { contact_name: string; email: string; phone: string; product: { id: string; name: string; sku: string; model: string | null } | null };
}

export default function Rfq({ prefill }: Props) {
    const firstItem: Item = prefill.product
        ? { product_id: prefill.product.id, description: `${prefill.product.name} (${prefill.product.sku})`, quantity: 10, specifications: '' }
        : { product_id: null, description: '', quantity: 1, specifications: '' };

    const form = useForm({
        contact_name: prefill.contact_name,
        email: prefill.email,
        phone: prefill.phone ?? '',
        company: '',
        delivery_location: '',
        needed_by: '',
        notes: '',
        items: [firstItem],
    });

    const setItem = (i: number, patch: Partial<Item>) => form.setData('items', form.data.items.map((it, idx) => (idx === i ? { ...it, ...patch } : it)));
    const errors = form.errors as Record<string, string>;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('rfq.store'), { preserveScroll: true, onSuccess: () => form.reset() });
    };

    return (
        <StoreLayout title="Request a Quote">
            <div className="mx-auto grid max-w-6xl gap-10 px-4 pt-10 sm:px-6 lg:grid-cols-[1fr_1.4fr]">
                <div>
                    <p className="eyebrow">Bulk & project orders</p>
                    <h1 className="font-display mt-2 text-5xl leading-none font-bold uppercase">Request a quotation</h1>
                    <p className="text-muted-foreground mt-4 text-sm leading-relaxed">
                        Outfitting a site, fleet or facility? Tell us what you need — our procurement team will assess sourcing, pricing and lead times and send you a formal
                        quotation.
                    </p>
                    <ol className="mt-8 space-y-4 text-sm">
                        {['Submit your requirements', 'We assess sourcing & lead time', 'Receive your quotation', 'Accept and we convert it to an order'].map((s, i) => (
                            <li key={s} className="flex items-center gap-3">
                                <span className="bg-ink text-brand flex size-8 items-center justify-center rounded-full text-xs font-bold">{i + 1}</span>
                                {s}
                            </li>
                        ))}
                    </ol>
                </div>

                <form onSubmit={submit} className="space-y-6 rounded-3xl bg-white p-6 sm:p-8">
                    <div className="grid gap-4 sm:grid-cols-2">
                        <Field label="Full name" error={errors.contact_name}>
                            <input required value={form.data.contact_name} onChange={(e) => form.setData('contact_name', e.target.value)} className="input" />
                        </Field>
                        <Field label="Email" error={errors.email}>
                            <input required type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} className="input" />
                        </Field>
                        <Field label="Phone" error={errors.phone}>
                            <input value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} className="input" />
                        </Field>
                        <Field label="Company / Organisation" error={errors.company}>
                            <input value={form.data.company} onChange={(e) => form.setData('company', e.target.value)} className="input" />
                        </Field>
                        <Field label="Delivery location" error={errors.delivery_location}>
                            <input value={form.data.delivery_location} onChange={(e) => form.setData('delivery_location', e.target.value)} className="input" placeholder="City, State" />
                        </Field>
                        <Field label="Needed by" error={errors.needed_by}>
                            <input type="date" value={form.data.needed_by} onChange={(e) => form.setData('needed_by', e.target.value)} className="input" />
                        </Field>
                    </div>

                    <div>
                        <p className="mb-3 text-sm font-semibold">Items</p>
                        <div className="space-y-3">
                            {form.data.items.map((item, i) => (
                                <div key={i} className="bg-canvas grid gap-3 rounded-2xl p-4 sm:grid-cols-[1fr_110px_auto]">
                                    <div className="space-y-2">
                                        <input
                                            required
                                            placeholder="Product or description, e.g. 4MP outdoor IP camera"
                                            value={item.description}
                                            onChange={(e) => setItem(i, { description: e.target.value, product_id: null })}
                                            className="input bg-white"
                                        />
                                        <input placeholder="Specifications (optional)" value={item.specifications} onChange={(e) => setItem(i, { specifications: e.target.value })} className="input bg-white" />
                                        <InputError message={errors[`items.${i}.description`]} />
                                    </div>
                                    <div>
                                        <input
                                            required
                                            type="number"
                                            min={1}
                                            aria-label="Quantity"
                                            value={item.quantity}
                                            onChange={(e) => setItem(i, { quantity: Number(e.target.value) })}
                                            className="input bg-white"
                                        />
                                        <InputError message={errors[`items.${i}.quantity`]} />
                                    </div>
                                    <button
                                        type="button"
                                        disabled={form.data.items.length === 1}
                                        onClick={() => form.setData('items', form.data.items.filter((_, idx) => idx !== i))}
                                        className="h-10 self-start rounded-lg px-2 text-neutral-400 hover:text-red-600 disabled:opacity-30"
                                        aria-label="Remove item"
                                    >
                                        <Trash2 className="size-4" />
                                    </button>
                                </div>
                            ))}
                        </div>
                        <button
                            type="button"
                            onClick={() => form.setData('items', [...form.data.items, { product_id: null, description: '', quantity: 1, specifications: '' }])}
                            className="mt-3 inline-flex items-center gap-1.5 text-sm font-semibold"
                        >
                            <Plus className="size-4" /> Add item
                        </button>
                        <InputError message={errors.items} />
                    </div>

                    <Field label="Notes" error={errors.notes}>
                        <textarea rows={4} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} className="input h-auto py-2" placeholder="Site details, installation needs, budget…" />
                    </Field>

                    <button disabled={form.processing} className="bg-ink h-12 w-full rounded-full text-sm font-semibold text-white disabled:opacity-50">
                        {form.processing ? 'Submitting…' : 'Submit RFQ'}
                    </button>
                </form>
            </div>
        </StoreLayout>
    );
}

function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
    return (
        <label className="block">
            <span className="mb-1.5 block text-xs font-medium text-neutral-600">{label}</span>
            {children}
            <InputError message={error} className="mt-1" />
        </label>
    );
}
