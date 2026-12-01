import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, Field, FilterChips, Modal, Select, Table } from '@/components/admin/ui';
import { Pagination } from '@/components/store/pagination';
import { formatMoney } from '@/lib/format';
import type { Option, PageLink } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import { useState } from 'react';

interface Rec {
    id: string;
    reference: string;
    status: string;
    supplier: string | null;
    product: string | null;
    description: string;
    quantity: number;
    unit_cost: string;
    currency: string;
    order: { id: string; reference: string } | null;
    fulfillment: string | null;
    supplier_reference: string | null;
    expected_at: string | null;
    received_at: string | null;
}
interface Pending {
    id: string;
    reference: string;
    order: string;
    order_id: string;
    supplier_id: string | null;
    supplier: string | null;
    items: { product_id: string | null; name: string; quantity: number }[];
}
interface Props {
    records: { data: Rec[]; links: PageLink[] };
    filters: { status?: string };
    statuses: Option[];
    suppliers: Option[];
    products: (Option & { supplier_id: string | null })[];
    pending: Pending[];
}

export default function Procurement({ records, filters, statuses, suppliers, products, pending }: Props) {
    const [draft, setDraft] = useState<Record<string, string> | null>(null);

    const act = (r: Rec, action: string) => {
        const supplier_reference = action === 'order' ? (prompt('Supplier order reference (optional)') ?? undefined) : undefined;
        if (action === 'cancel' && !confirm(`Cancel ${r.reference}?`)) return;
        router.post(route('admin.procurement.transition', r.id), { action, supplier_reference }, { preserveScroll: true });
    };

    return (
        <AdminPage title="Procurement" breadcrumbs={[{ title: 'Procurement', href: '#' }]} actions={<Btn onClick={() => setDraft({})}>New procurement</Btn>}>
            {pending.length > 0 && (
                <Panel title={`Orders waiting on procurement (${pending.length})`}>
                    <ul className="divide-y text-sm">
                        {pending.map((p) => (
                            <li key={p.id} className="flex flex-wrap items-center justify-between gap-2 py-2">
                                <span>
                                    <Link href={route('admin.orders.show', p.order_id)} className="font-medium hover:underline">
                                        {p.reference}
                                    </Link>
                                    <span className="text-muted-foreground"> · {p.items.map((i) => `${i.quantity}× ${i.name}`).join(', ')}</span>
                                    {p.supplier && <span className="text-muted-foreground block text-xs">Supplier: {p.supplier}</span>}
                                </span>
                                <Btn
                                    variant="outline"
                                    onClick={() =>
                                        setDraft({
                                            fulfillment_id: p.id,
                                            supplier_id: p.supplier_id ?? '',
                                            product_id: p.items[0]?.product_id ?? '',
                                            description: p.items.map((i) => i.name).join(', ').slice(0, 250),
                                            quantity: String(p.items.reduce((s, i) => s + i.quantity, 0)),
                                        })
                                    }
                                >
                                    Raise PO
                                </Btn>
                            </li>
                        ))}
                    </ul>
                </Panel>
            )}

            <FilterChips value={filters.status} options={[{ value: '', label: 'All' }, ...statuses]} routeName="admin.procurement.index" />

            <Table head={['Reference', 'Supplier / item', 'Qty × cost', 'For order', 'Status', '']} minWidth={860} empty={records.data.length === 0 && 'No procurement records.'}>
                {records.data.map((r) => (
                    <tr key={r.id}>
                        <td className="p-3">
                            <span className="font-mono text-xs">{r.reference}</span>
                            {r.supplier_reference && <p className="text-muted-foreground text-xs">Supplier ref {r.supplier_reference}</p>}
                        </td>
                        <td className="p-3">
                            {r.supplier}
                            <p className="text-muted-foreground text-xs">{r.product ?? r.description}</p>
                        </td>
                        <td className="p-3 tabular-nums">
                            {r.quantity} × {formatMoney(r.unit_cost, r.currency)}
                        </td>
                        <td className="p-3 text-xs">
                            {r.order ? (
                                <Link href={route('admin.orders.show', r.order.id)} className="underline">
                                    {r.order.reference}
                                </Link>
                            ) : (
                                <span className="text-muted-foreground">Stock replenishment</span>
                            )}
                        </td>
                        <td className="p-3">
                            <StatusPill value={r.status} />
                            {r.expected_at && r.status === 'ORDERED' && <p className="text-muted-foreground text-xs">ETA {r.expected_at}</p>}
                            {r.received_at && <p className="text-muted-foreground text-xs">{r.received_at}</p>}
                        </td>
                        <td className="space-x-2 p-3 text-right whitespace-nowrap">
                            {r.status === 'DRAFT' && (
                                <button className="text-xs font-semibold underline" onClick={() => act(r, 'order')}>
                                    Mark ordered
                                </button>
                            )}
                            {r.status === 'ORDERED' && (
                                <button className="text-xs font-semibold underline" onClick={() => act(r, 'receive')}>
                                    Receive
                                </button>
                            )}
                            {['DRAFT', 'ORDERED'].includes(r.status) && (
                                <button className="text-xs text-red-600 underline" onClick={() => act(r, 'cancel')}>
                                    Cancel
                                </button>
                            )}
                        </td>
                    </tr>
                ))}
            </Table>
            <Pagination links={records.links} />
            {draft && <ProcurementForm initial={draft} suppliers={suppliers} products={products} onClose={() => setDraft(null)} />}
        </AdminPage>
    );
}

function ProcurementForm({ initial, suppliers, products, onClose }: { initial: Record<string, string>; suppliers: Option[]; products: (Option & { supplier_id: string | null })[]; onClose: () => void }) {
    const form = useForm({
        supplier_id: initial.supplier_id ?? '',
        product_id: initial.product_id ?? '',
        fulfillment_id: initial.fulfillment_id ?? '',
        description: initial.description ?? '',
        quantity: initial.quantity ?? '1',
        unit_cost: '',
        expected_at: '',
        supplier_reference: '',
        notes: '',
    });
    return (
        <Modal open onClose={onClose} title={initial.fulfillment_id ? 'Purchase for customer order' : 'Stock replenishment'}>
            <form
                className="space-y-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.transform((d) => ({ ...d, product_id: d.product_id || null, fulfillment_id: d.fulfillment_id || null, expected_at: d.expected_at || null }));
                    form.post(route('admin.procurement.store'), { onSuccess: onClose, preserveScroll: true });
                }}
            >
                <Field label="Supplier" error={form.errors.supplier_id}>
                    <Select value={form.data.supplier_id} onChange={(v) => form.setData('supplier_id', v)} options={suppliers} placeholder="Select supplier" required />
                </Field>
                <Field label="Product (optional for custom items)" error={form.errors.product_id}>
                    <Select
                        value={form.data.product_id}
                        onChange={(v) => {
                            form.setData((d) => ({ ...d, product_id: v, description: d.description || products.find((p) => p.value === v)?.label || '' }));
                        }}
                        options={products}
                        placeholder="— None —"
                    />
                </Field>
                <Field label="Description" error={form.errors.description}>
                    <input className="input" value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} required />
                </Field>
                <div className="grid grid-cols-2 gap-3">
                    <Field label="Quantity" error={form.errors.quantity}>
                        <input className="input" type="number" min={1} value={form.data.quantity} onChange={(e) => form.setData('quantity', e.target.value)} required />
                    </Field>
                    <Field label="Unit cost (₦)" error={form.errors.unit_cost}>
                        <input className="input" inputMode="decimal" value={form.data.unit_cost} onChange={(e) => form.setData('unit_cost', e.target.value)} required />
                    </Field>
                    <Field label="Expected delivery">
                        <input className="input" type="date" value={form.data.expected_at} onChange={(e) => form.setData('expected_at', e.target.value)} />
                    </Field>
                    <Field label="Supplier reference">
                        <input className="input" value={form.data.supplier_reference} onChange={(e) => form.setData('supplier_reference', e.target.value)} />
                    </Field>
                </div>
                <Field label="Notes">
                    <textarea rows={2} className="input h-auto py-2" value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                </Field>
                <p className="text-muted-foreground text-xs">
                    {initial.fulfillment_id
                        ? 'Receiving this purchase moves the order\'s fulfillment task to Ready for dispatch (goods go to the customer, not general stock).'
                        : 'Receiving this purchase adds the quantity to sellable stock.'}
                </p>
                <Btn disabled={form.processing} className="w-full">
                    Create draft
                </Btn>
            </form>
        </Modal>
    );
}
