import { AdminPage, Panel } from '@/components/admin/admin-page';
import { DocumentUpload } from '@/components/admin/document-upload';
import { AdminImage, ProductImages } from '@/components/admin/product-images';
import { StatusPill } from '@/components/admin/status-pill';
import InputError from '@/components/input-error';
import { cn } from '@/lib/utils';
import type { Option, SharedData } from '@/types';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { AlertTriangle, Plus, Trash2 } from 'lucide-react';
import { FormEvent, useState } from 'react';

type Spec = { group: string; name: string; value: string; unit: string };

interface ProductData {
    id: string;
    slug: string;
    sku: string;
    name: string;
    short_description: string | null;
    description: string | null;
    category_id: string;
    brand_id: string | null;
    model: string | null;
    supplier_id: string | null;
    source: string;
    fulfillment_method: string;
    cost_price: string;
    price: string;
    compare_at_price: string | null;
    stock_quantity: number;
    reserved_quantity: number;
    low_stock_threshold: number;
    availability: string;
    lead_time_days: number | null;
    warranty_months: number | null;
    warranty_terms: string | null;
    regulatory_class: string;
    compliance_status: string;
    publication_status: string;
    is_featured: boolean;
    badge: string | null;
    margin_percent: number | null;
    specifications: Spec[];
    images: AdminImage[];
    documents: { id: string; type: string; title: string; status: string; document_number: string | null; expires_at: string | null; url: string }[];
    approvals: { id: string; decision: string; reason: string; reviewer: string; at: string }[];
    movements: { id: string; type: string; quantity: number; balance_after: number; reason: string | null; actor: string | null; at: string }[];
    publication_blockers: string[];
}

interface Props {
    product: ProductData | null;
    options: Record<'categories' | 'brands' | 'suppliers' | 'sources' | 'fulfillment' | 'availability' | 'regulatory', Option[]>;
}

export default function ProductForm({ product, options }: Props) {
    const { auth } = usePage<SharedData>().props;
    const can = (p: string) => auth.permissions.includes(p);
    const editable = can('products.manage');

    const form = useForm({
        sku: product?.sku ?? '',
        name: product?.name ?? '',
        short_description: product?.short_description ?? '',
        description: product?.description ?? '',
        category_id: product?.category_id ?? '',
        brand_id: product?.brand_id ?? '',
        model: product?.model ?? '',
        source: product?.source ?? 'NEMTEK_OWNED',
        supplier_id: product?.supplier_id ?? '',
        fulfillment_method: product?.fulfillment_method ?? 'NEMTEK_WAREHOUSE',
        cost_price: product?.cost_price ?? '',
        price: product?.price ?? '',
        compare_at_price: product?.compare_at_price ?? '',
        low_stock_threshold: product?.low_stock_threshold ?? 5,
        availability: product?.availability ?? 'UNVERIFIED',
        lead_time_days: product?.lead_time_days?.toString() ?? '',
        warranty_months: product?.warranty_months?.toString() ?? '',
        warranty_terms: product?.warranty_terms ?? '',
        regulatory_class: product?.regulatory_class ?? 'STANDARD',
        is_featured: product?.is_featured ?? false,
        badge: product?.badge ?? '',
        specifications: (product?.specifications ?? []).map((s) => ({ group: s.group ?? '', name: s.name, value: s.value, unit: s.unit ?? '' })) as Spec[],
    });
    const errors = form.errors as Record<string, string>;

    const submit = (e: FormEvent) => {
        e.preventDefault();
        product ? form.put(route('admin.products.update', product.id), { preserveScroll: true }) : form.post(route('admin.products.store'));
    };

    const setSpec = (i: number, patch: Partial<Spec>) => form.setData('specifications', form.data.specifications.map((s, idx) => (idx === i ? { ...s, ...patch } : s)));

    const regulated = form.data.regulatory_class !== 'STANDARD';

    return (
        <AdminPage
            title={product ? product.name : 'New product'}
            breadcrumbs={[
                { title: 'Products', href: route('admin.products.index') },
                { title: product ? product.sku : 'New', href: '#' },
            ]}
            actions={
                product && (
                    <div className="flex items-center gap-2">
                        <StatusPill value={product.publication_status} />
                        {product.regulatory_class !== 'STANDARD' && <StatusPill value={product.compliance_status} />}
                    </div>
                )
            }
        >
            <div className="grid gap-6 xl:grid-cols-[1fr_360px]">
                <form onSubmit={submit} className="space-y-6">
                    <fieldset disabled={!editable} className="space-y-6">
                        <Panel title="Basics">
                            <div className="grid gap-4 sm:grid-cols-2">
                                <Field label="Product name" error={errors.name} className="sm:col-span-2">
                                    <input className="input" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                                </Field>
                                <Field label="SKU" error={errors.sku}>
                                    <input className="input" value={form.data.sku} onChange={(e) => form.setData('sku', e.target.value)} required />
                                </Field>
                                <Field label="Model" error={errors.model}>
                                    <input className="input" value={form.data.model} onChange={(e) => form.setData('model', e.target.value)} />
                                </Field>
                                <Field label="Category" error={errors.category_id}>
                                    <Select value={form.data.category_id} onChange={(v) => form.setData('category_id', v)} options={options.categories} placeholder="Select category" required />
                                </Field>
                                <Field label="Brand" error={errors.brand_id}>
                                    <Select value={form.data.brand_id} onChange={(v) => form.setData('brand_id', v)} options={options.brands} placeholder="No brand" />
                                </Field>
                                <Field label="Short description" error={errors.short_description} className="sm:col-span-2">
                                    <input className="input" value={form.data.short_description} onChange={(e) => form.setData('short_description', e.target.value)} maxLength={500} />
                                </Field>
                                <Field label="Full description" error={errors.description} className="sm:col-span-2">
                                    <textarea rows={5} className="input h-auto py-2" value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                                </Field>
                            </div>
                        </Panel>

                        <Panel title="Sourcing & pricing">
                            <div className="grid gap-4 sm:grid-cols-3">
                                <Field label="Inventory source" error={errors.source}>
                                    <Select value={form.data.source} onChange={(v) => form.setData('source', v)} options={options.sources} />
                                </Field>
                                <Field label="Supplier" error={errors.supplier_id}>
                                    <Select
                                        value={form.data.supplier_id}
                                        onChange={(v) => form.setData('supplier_id', v)}
                                        options={options.suppliers}
                                        placeholder={form.data.source === 'NEMTEK_OWNED' ? 'N/A — NEMTEK owned' : 'Select supplier'}
                                        disabled={form.data.source === 'NEMTEK_OWNED'}
                                    />
                                </Field>
                                <Field label="Fulfillment" error={errors.fulfillment_method}>
                                    <Select value={form.data.fulfillment_method} onChange={(v) => form.setData('fulfillment_method', v)} options={options.fulfillment} />
                                </Field>
                                <Field label="Procurement cost (₦)" error={errors.cost_price}>
                                    <input className="input" inputMode="decimal" value={form.data.cost_price} onChange={(e) => form.setData('cost_price', e.target.value)} required />
                                </Field>
                                <Field label="Selling price (₦)" error={errors.price}>
                                    <input className="input" inputMode="decimal" value={form.data.price} onChange={(e) => form.setData('price', e.target.value)} required />
                                </Field>
                                <Field label="Compare-at price (₦)" error={errors.compare_at_price}>
                                    <input className="input" inputMode="decimal" value={form.data.compare_at_price} onChange={(e) => form.setData('compare_at_price', e.target.value)} />
                                </Field>
                            </div>
                            {product?.margin_percent !== null && product?.margin_percent !== undefined && (
                                <p className="text-muted-foreground mt-3 text-xs">
                                    Current margin: <strong className={product.margin_percent < 10 ? 'text-red-600' : 'text-foreground'}>{product.margin_percent}%</strong>
                                </p>
                            )}
                        </Panel>

                        <Panel title="Availability & warranty">
                            <div className="grid gap-4 sm:grid-cols-3">
                                <Field label="Availability" error={errors.availability}>
                                    <Select value={form.data.availability} onChange={(v) => form.setData('availability', v)} options={options.availability} />
                                </Field>
                                <Field label="Lead time (days)" error={errors.lead_time_days}>
                                    <input className="input" type="number" min={0} value={form.data.lead_time_days} onChange={(e) => form.setData('lead_time_days', e.target.value)} />
                                </Field>
                                <Field label="Low-stock threshold" error={errors.low_stock_threshold}>
                                    <input className="input" type="number" min={0} value={form.data.low_stock_threshold} onChange={(e) => form.setData('low_stock_threshold', Number(e.target.value))} />
                                </Field>
                                <Field label="Warranty (months)" error={errors.warranty_months}>
                                    <input className="input" type="number" min={0} value={form.data.warranty_months} onChange={(e) => form.setData('warranty_months', e.target.value)} />
                                </Field>
                                <Field label="Warranty terms" error={errors.warranty_terms} className="sm:col-span-2">
                                    <input className="input" value={form.data.warranty_terms} onChange={(e) => form.setData('warranty_terms', e.target.value)} />
                                </Field>
                                <Field label="Merchandising badge" error={errors.badge}>
                                    <input className="input" value={form.data.badge} onChange={(e) => form.setData('badge', e.target.value)} placeholder="e.g. Best Seller" />
                                </Field>
                                <label className="flex items-center gap-2 self-end pb-2 text-sm">
                                    <input type="checkbox" checked={form.data.is_featured} onChange={(e) => form.setData('is_featured', e.target.checked)} /> Featured on storefront
                                </label>
                            </div>
                            <p className="text-muted-foreground mt-3 text-xs">Stock-driven statuses (In stock / Low / Out / On order) are recalculated automatically on every stock movement. Unverified and Discontinued are manual.</p>
                        </Panel>

                        <Panel title="Regulatory classification">
                            <div className="grid gap-4 sm:grid-cols-3">
                                <Field label="Classification" error={errors.regulatory_class}>
                                    <Select value={form.data.regulatory_class} onChange={(v) => form.setData('regulatory_class', v)} options={options.regulatory} />
                                </Field>
                                {regulated && (
                                    <div className="flex gap-2 rounded-lg bg-amber-50 p-3 text-xs text-amber-900 sm:col-span-2">
                                        <AlertTriangle className="size-4 shrink-0" />
                                        Regulated products stay unpublished and unpurchasable until documents are attached and a Compliance Manager approves them. Changing the
                                        classification resets any prior approval.
                                    </div>
                                )}
                            </div>
                        </Panel>

                        <Panel
                            title="Technical specifications"
                            actions={
                                <button
                                    type="button"
                                    onClick={() => form.setData('specifications', [...form.data.specifications, { group: '', name: '', value: '', unit: '' }])}
                                    className="inline-flex items-center gap-1 text-xs font-semibold"
                                >
                                    <Plus className="size-3.5" /> Add row
                                </button>
                            }
                        >
                            {form.data.specifications.length === 0 && <p className="text-muted-foreground text-sm">No specifications yet.</p>}
                            <div className="space-y-2">
                                {form.data.specifications.map((s, i) => (
                                    <div key={i} className="grid grid-cols-[1fr_1fr_1fr_80px_auto] gap-2">
                                        <input className="input" placeholder="Group" value={s.group} onChange={(e) => setSpec(i, { group: e.target.value })} />
                                        <input className="input" placeholder="Name" value={s.name} onChange={(e) => setSpec(i, { name: e.target.value })} required />
                                        <input className="input" placeholder="Value" value={s.value} onChange={(e) => setSpec(i, { value: e.target.value })} required />
                                        <input className="input" placeholder="Unit" value={s.unit} onChange={(e) => setSpec(i, { unit: e.target.value })} />
                                        <button type="button" aria-label="Remove spec" onClick={() => form.setData('specifications', form.data.specifications.filter((_, idx) => idx !== i))} className="text-muted-foreground px-2 hover:text-red-600">
                                            <Trash2 className="size-4" />
                                        </button>
                                    </div>
                                ))}
                            </div>
                        </Panel>
                    </fieldset>

                    {editable && (
                        <div className="bg-background/80 sticky bottom-0 flex justify-end gap-2 border-t py-4 backdrop-blur">
                            <Link href={route('admin.products.index')} className="rounded-lg border px-4 py-2 text-sm">
                                Cancel
                            </Link>
                            <button disabled={form.processing} className="bg-ink rounded-lg px-5 py-2 text-sm font-semibold text-white disabled:opacity-50">
                                {product ? 'Save changes' : 'Create draft'}
                            </button>
                        </div>
                    )}
                </form>

                {product && <Sidebar product={product} can={can} />}
            </div>
        </AdminPage>
    );
}

function Sidebar({ product, can }: { product: ProductData; can: (p: string) => boolean }) {
    const stock = useForm({ type: 'RECEIPT', quantity: '', reason: '' });
    const [confirming, setConfirming] = useState(false);
    const post = (name: string) => router.post(route(name, product.id), {}, { preserveScroll: true });
    const published = product.publication_status === 'PUBLISHED';
    const regulated = product.regulatory_class !== 'STANDARD';

    return (
        <div className="space-y-6">
            <ProductImages productId={product.id} images={product.images} editable={can('products.manage')} />

            <Panel title="Publication">
                {product.publication_blockers.length > 0 && !published && (
                    <ul className="mb-4 space-y-1.5 rounded-lg bg-amber-50 p-3 text-xs text-amber-900">
                        {product.publication_blockers.map((b) => (
                            <li key={b} className="flex gap-1.5">
                                <AlertTriangle className="mt-px size-3.5 shrink-0" /> {b}
                            </li>
                        ))}
                    </ul>
                )}
                {can('products.publish') &&
                    (published ? (
                        <button onClick={() => post('admin.products.unpublish')} className="w-full rounded-lg border px-4 py-2 text-sm font-semibold">
                            Unpublish
                        </button>
                    ) : (
                        <button
                            onClick={() => post('admin.products.publish')}
                            disabled={product.publication_blockers.length > 0}
                            className="bg-brand text-ink w-full rounded-lg px-4 py-2 text-sm font-semibold disabled:opacity-40"
                        >
                            Publish to storefront
                        </button>
                    ))}
                {published && (
                    <a href={route('products.show', product.slug)} className="text-muted-foreground mt-2 block text-center text-xs hover:underline" target="_blank" rel="noreferrer">
                        Storefront preview
                    </a>
                )}
            </Panel>

            {regulated && (
                <Panel title="Compliance">
                    <ul className="space-y-2 text-sm">
                        {product.documents.length === 0 && <li className="text-muted-foreground text-xs">No documents attached yet.</li>}
                        {product.documents.map((d) => (
                            <li key={d.id} className="flex items-center justify-between gap-2">
                                <a href={d.url} target="_blank" rel="noreferrer" className="min-w-0 hover:underline">
                                    <span className="block truncate">{d.title}</span>
                                    <span className="text-muted-foreground text-[11px]">
                                        {d.type.replaceAll('_', ' ').toLowerCase()}
                                        {d.expires_at && ` · expires ${d.expires_at}`}
                                    </span>
                                </a>
                                <StatusPill value={d.status} />
                            </li>
                        ))}
                    </ul>
                    {can('products.manage') && <DocumentUpload productId={product.id} />}
                    {can('products.manage') && product.compliance_status === 'DOCUMENTS_REQUIRED' && (
                        <button onClick={() => post('admin.products.submit-review')} className="mt-4 w-full rounded-lg border px-4 py-2 text-sm font-semibold">
                            Submit for compliance review
                        </button>
                    )}
                    {product.approvals.length > 0 && (
                        <div className="mt-4 border-t pt-4">
                            <p className="text-muted-foreground mb-2 text-xs font-medium">Decision history</p>
                            <ul className="space-y-3 text-xs">
                                {product.approvals.map((a) => (
                                    <li key={a.id}>
                                        <StatusPill value={a.decision} /> <span className="text-muted-foreground">by {a.reviewer} · {a.at}</span>
                                        <p className="mt-1">{a.reason}</p>
                                    </li>
                                ))}
                            </ul>
                        </div>
                    )}
                </Panel>
            )}

            <Panel title="Inventory">
                <div className="grid grid-cols-2 gap-3 text-center">
                    <div className="bg-muted rounded-lg p-3">
                        <p className="text-2xl font-bold tabular-nums">{product.stock_quantity}</p>
                        <p className="text-muted-foreground text-xs">On hand</p>
                    </div>
                    <div className="bg-muted rounded-lg p-3">
                        <p className="text-2xl font-bold tabular-nums">{product.reserved_quantity}</p>
                        <p className="text-muted-foreground text-xs">Reserved</p>
                    </div>
                </div>

                {can('inventory.manage') && (
                    <form
                        className="mt-4 space-y-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            if (!confirming) return setConfirming(true);
                            stock.post(route('admin.products.stock', product.id), { preserveScroll: true, onSuccess: () => (stock.reset(), setConfirming(false)) });
                        }}
                    >
                        <div className="grid grid-cols-2 gap-2">
                            <select className="input" value={stock.data.type} onChange={(e) => stock.setData('type', e.target.value)} aria-label="Movement type">
                                <option value="RECEIPT">Receipt (+)</option>
                                <option value="RETURN">Return (+)</option>
                                <option value="ADJUSTMENT">Adjustment (±)</option>
                            </select>
                            <input className="input" type="number" placeholder="Qty" value={stock.data.quantity} onChange={(e) => stock.setData('quantity', e.target.value)} required />
                        </div>
                        <input className="input" placeholder="Reason / reference (e.g. PO-1042)" value={stock.data.reason} onChange={(e) => stock.setData('reason', e.target.value)} required />
                        <InputError message={stock.errors.quantity ?? stock.errors.reason} />
                        <button disabled={stock.processing} className={cn('w-full rounded-lg px-4 py-2 text-sm font-semibold', confirming ? 'bg-amber-500 text-white' : 'border')}>
                            {confirming ? 'Confirm stock movement' : 'Record movement'}
                        </button>
                    </form>
                )}

                {product.movements.length > 0 && (
                    <ul className="mt-4 divide-y border-t text-xs">
                        {product.movements.map((m) => (
                            <li key={m.id} className="flex items-center justify-between gap-2 py-2">
                                <span className="min-w-0">
                                    <span className="font-medium">{m.type}</span> <span className="text-muted-foreground">· {m.reason ?? '—'}</span>
                                    <span className="text-muted-foreground block truncate">
                                        {m.actor ?? 'System'} · {m.at}
                                    </span>
                                </span>
                                <span className={cn('font-semibold tabular-nums', m.quantity > 0 ? 'text-brand-600' : 'text-red-600')}>
                                    {m.quantity > 0 ? '+' : ''}
                                    {m.quantity} → {m.balance_after}
                                </span>
                            </li>
                        ))}
                    </ul>
                )}
            </Panel>
        </div>
    );
}

function Field({ label, error, className, children }: { label: string; error?: string; className?: string; children: React.ReactNode }) {
    return (
        <label className={cn('block', className)}>
            <span className="text-muted-foreground mb-1.5 block text-xs font-medium">{label}</span>
            {children}
            <InputError message={error} className="mt-1" />
        </label>
    );
}

function Select({ value, onChange, options, placeholder, required, disabled }: { value: string; onChange: (v: string) => void; options: Option[]; placeholder?: string; required?: boolean; disabled?: boolean }) {
    return (
        <select className="input" value={value} onChange={(e) => onChange(e.target.value)} required={required} disabled={disabled}>
            {placeholder !== undefined && <option value="">{placeholder}</option>}
            {options.map((o) => (
                <option key={o.value} value={o.value}>
                    {o.label}
                </option>
            ))}
        </select>
    );
}
