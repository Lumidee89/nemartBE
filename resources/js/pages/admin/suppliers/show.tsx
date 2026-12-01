import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, Field, Select, Table, Toggle } from '@/components/admin/ui';
import { formatMoney } from '@/lib/format';
import type { Option } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import { BadgeCheck } from 'lucide-react';
import { useState } from 'react';
import { SupplierForm } from './index';

interface SP {
    id: string;
    product_id: string;
    product: string | null;
    sku: string | null;
    supplier_sku: string | null;
    procurement_cost: string;
    lead_time_days: number | null;
    available_quantity: number | null;
    image_use_authorized: boolean;
    spec_use_authorized: boolean;
    availability_verified_at: string | null;
    fulfillment_arrangement: string | null;
}

interface Props {
    supplier: Record<string, unknown> & {
        id: string;
        name: string;
        is_verified: boolean;
        verified_at: string | null;
        products: SP[];
        procurement: { id: string; reference: string; description: string; quantity: number; unit_cost: string; status: string; created_at: string }[];
    };
    productOptions: Option[];
    canManage: boolean;
}

export default function SupplierShow({ supplier, productOptions, canManage }: Props) {
    const [editing, setEditing] = useState(false);
    const form = useForm<{ product_id: string; supplier_sku: string; procurement_cost: string; lead_time_days: string; available_quantity: string; image_use_authorized: boolean; spec_use_authorized: boolean; availability_verified: boolean; fulfillment_arrangement: string }>({ product_id: '', supplier_sku: '', procurement_cost: '', lead_time_days: '', available_quantity: '', image_use_authorized: false, spec_use_authorized: false, availability_verified: true, fulfillment_arrangement: '' });

    return (
        <AdminPage
            title={supplier.name}
            breadcrumbs={[
                { title: 'Suppliers', href: route('admin.suppliers.index') },
                { title: supplier.name, href: '#' },
            ]}
            actions={canManage && <Btn variant="outline" onClick={() => setEditing(true)}>Edit supplier</Btn>}
        >
            <div className="grid gap-6 xl:grid-cols-[1fr_340px]">
                <div className="space-y-6">
                    <Panel title="Sourced products & terms">
                        <Table head={['Product', 'Supplier SKU', 'Cost', 'Lead time', 'Authorised', 'Verified', '']} minWidth={760} empty={supplier.products.length === 0 && 'No products linked yet.'}>
                            {supplier.products.map((p) => (
                                <tr key={p.id}>
                                    <td className="p-3">
                                        {p.product}
                                        <p className="text-muted-foreground text-xs">{p.sku}</p>
                                    </td>
                                    <td className="p-3 text-xs">{p.supplier_sku ?? '—'}</td>
                                    <td className="p-3 tabular-nums">{formatMoney(p.procurement_cost)}</td>
                                    <td className="p-3 text-xs">{p.lead_time_days ? `${p.lead_time_days} days` : '—'}</td>
                                    <td className="p-3 text-xs">
                                        {p.image_use_authorized ? 'Images ✓' : 'Images ✗'} · {p.spec_use_authorized ? 'Specs ✓' : 'Specs ✗'}
                                    </td>
                                    <td className="text-muted-foreground p-3 text-xs">{p.availability_verified_at ?? 'Never'}</td>
                                    <td className="p-3 text-right">
                                        {canManage && (
                                            <button className="text-xs text-red-600 underline" onClick={() => confirm('Remove this sourcing link?') && router.delete(route('admin.suppliers.products.destroy', [supplier.id, p.id]), { preserveScroll: true })}>
                                                Remove
                                            </button>
                                        )}
                                    </td>
                                </tr>
                            ))}
                        </Table>
                        {canManage && (
                            <form
                                className="mt-4 grid gap-3 border-t pt-4 sm:grid-cols-3"
                                onSubmit={(e) => {
                                    e.preventDefault();
                                    form.post(route('admin.suppliers.products.upsert', supplier.id), { preserveScroll: true, onSuccess: () => form.reset() });
                                }}
                            >
                                <Field label="Product" error={form.errors.product_id} className="sm:col-span-3">
                                    <Select value={form.data.product_id} onChange={(v) => form.setData('product_id', v)} options={productOptions} placeholder="Select product" required />
                                </Field>
                                <Field label="Procurement cost (₦)" error={form.errors.procurement_cost}>
                                    <input className="input" inputMode="decimal" value={form.data.procurement_cost} onChange={(e) => form.setData('procurement_cost', e.target.value)} required />
                                </Field>
                                <Field label="Supplier SKU">
                                    <input className="input" value={form.data.supplier_sku} onChange={(e) => form.setData('supplier_sku', e.target.value)} />
                                </Field>
                                <Field label="Lead time (days)">
                                    <input className="input" type="number" min={0} value={form.data.lead_time_days} onChange={(e) => form.setData('lead_time_days', e.target.value)} />
                                </Field>
                                <Field label="Fulfillment arrangement" className="sm:col-span-3">
                                    <input className="input" placeholder="e.g. Supplier delivers direct to customer in Lagos within 48h" value={form.data.fulfillment_arrangement} onChange={(e) => form.setData('fulfillment_arrangement', e.target.value)} />
                                </Field>
                                <div className="flex flex-wrap gap-4 sm:col-span-3">
                                    <Toggle checked={form.data.image_use_authorized} onChange={(v) => form.setData('image_use_authorized', v)} label="Image use authorised" />
                                    <Toggle checked={form.data.spec_use_authorized} onChange={(v) => form.setData('spec_use_authorized', v)} label="Spec use authorised" />
                                    <Toggle checked={form.data.availability_verified} onChange={(v) => form.setData('availability_verified', v)} label="Availability verified today" />
                                </div>
                                <Btn disabled={form.processing} className="sm:col-span-3">
                                    Save sourcing terms
                                </Btn>
                            </form>
                        )}
                    </Panel>
                    <Panel title="Procurement history" actions={<Link href={route('admin.procurement.index')} className="text-xs underline">All procurement</Link>}>
                        <ul className="divide-y text-sm">
                            {supplier.procurement.length === 0 && <li className="text-muted-foreground">No procurement yet.</li>}
                            {supplier.procurement.map((r) => (
                                <li key={r.id} className="flex items-center justify-between gap-3 py-2">
                                    <span>
                                        <span className="font-mono text-xs">{r.reference}</span> — {r.quantity}× {r.description}
                                        <span className="text-muted-foreground block text-xs">
                                            {formatMoney(r.unit_cost)} each · {r.created_at}
                                        </span>
                                    </span>
                                    <StatusPill value={r.status} />
                                </li>
                            ))}
                        </ul>
                    </Panel>
                </div>
                <Panel title="Details">
                    <dl className="space-y-2 text-sm">
                        {supplier.is_verified ? (
                            <p className="text-brand-600 flex items-center gap-1.5 font-medium">
                                <BadgeCheck className="size-4" /> Verified {supplier.verified_at}
                            </p>
                        ) : (
                            <p className="text-amber-700">Not yet verified</p>
                        )}
                        {(['contact_name', 'email', 'phone', 'registration_number', 'address', 'country', 'notes'] as const).map((k) =>
                            supplier[k] ? (
                                <div key={k}>
                                    <dt className="text-muted-foreground text-xs capitalize">{k.replace('_', ' ')}</dt>
                                    <dd className="whitespace-pre-line">{String(supplier[k])}</dd>
                                </div>
                            ) : null,
                        )}
                    </dl>
                </Panel>
            </div>
            {editing && <SupplierForm initial={supplier} onClose={() => setEditing(false)} />}
        </AdminPage>
    );
}
