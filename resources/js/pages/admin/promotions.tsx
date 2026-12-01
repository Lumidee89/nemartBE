import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, Field, Modal, Select, Table, Toggle } from '@/components/admin/ui';
import { formatMoney } from '@/lib/format';
import type { Option } from '@/types';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

interface Promo {
    id: string;
    code: string;
    name: string;
    type: string;
    value: string;
    min_subtotal: string | null;
    max_discount: string | null;
    usage_limit: number | null;
    per_user_limit: number | null;
    used_count: number;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
    live: boolean;
}

export default function Promotions({ promotions, types }: { promotions: Promo[]; types: Option[] }) {
    const [editing, setEditing] = useState<Partial<Promo> | null>(null);
    return (
        <AdminPage title="Promotions" breadcrumbs={[{ title: 'Promotions', href: '#' }]} actions={<Btn onClick={() => setEditing({ type: 'PERCENT', is_active: true })}>New promo code</Btn>}>
            <Table head={['Code', 'Discount', 'Conditions', 'Usage', 'Window', 'Status', '']} minWidth={900} empty={promotions.length === 0 && 'No promotions yet.'}>
                {promotions.map((p) => (
                    <tr key={p.id}>
                        <td className="p-3">
                            <span className="font-mono font-semibold">{p.code}</span>
                            <p className="text-muted-foreground text-xs">{p.name}</p>
                        </td>
                        <td className="p-3">
                            {p.type === 'PERCENT' ? `${Number(p.value)}%` : formatMoney(p.value)}
                            {p.max_discount && <p className="text-muted-foreground text-xs">max {formatMoney(p.max_discount)}</p>}
                        </td>
                        <td className="text-muted-foreground p-3 text-xs">
                            {p.min_subtotal ? `Min spend ${formatMoney(p.min_subtotal)}` : 'Any order'}
                            {p.per_user_limit && <span className="block">{p.per_user_limit}× per customer</span>}
                        </td>
                        <td className="p-3 text-xs tabular-nums">
                            {p.used_count}
                            {p.usage_limit ? ` / ${p.usage_limit}` : ''}
                        </td>
                        <td className="text-muted-foreground p-3 text-xs">
                            {p.starts_at?.replace('T', ' ') ?? 'Now'} → {p.ends_at?.replace('T', ' ') ?? 'No end'}
                        </td>
                        <td className="p-3">
                            <StatusPill value={p.live ? 'PUBLISHED' : p.is_active ? 'PENDING' : 'ARCHIVED'} />
                        </td>
                        <td className="p-3 text-right">
                            <button className="text-xs underline" onClick={() => setEditing(p)}>
                                Edit
                            </button>
                        </td>
                    </tr>
                ))}
            </Table>
            {editing && <PromoForm initial={editing} types={types} onClose={() => setEditing(null)} />}
        </AdminPage>
    );
}

function PromoForm({ initial, types, onClose }: { initial: Partial<Promo>; types: Option[]; onClose: () => void }) {
    const form = useForm({
        code: initial.code ?? '',
        name: initial.name ?? '',
        type: initial.type ?? 'PERCENT',
        value: initial.value ?? '',
        min_subtotal: initial.min_subtotal ?? '',
        max_discount: initial.max_discount ?? '',
        starts_at: initial.starts_at ?? '',
        ends_at: initial.ends_at ?? '',
        usage_limit: initial.usage_limit?.toString() ?? '',
        per_user_limit: initial.per_user_limit?.toString() ?? '',
        is_active: initial.is_active ?? true,
    });
    const e = form.errors;
    return (
        <Modal open onClose={onClose} title={initial.id ? `Edit ${initial.code}` : 'New promo code'}>
            <form
                className="space-y-3"
                onSubmit={(ev) => {
                    ev.preventDefault();
                    form.transform((d) => Object.fromEntries(Object.entries(d).map(([k, v]) => [k, v === '' ? null : v])) as typeof d);
                    initial.id ? form.put(route('admin.promotions.update', initial.id), { onSuccess: onClose }) : form.post(route('admin.promotions.store'), { onSuccess: onClose });
                }}
            >
                <div className="grid grid-cols-2 gap-3">
                    <Field label="Code" error={e.code}>
                        <input className="input font-mono uppercase" value={form.data.code} onChange={(ev) => form.setData('code', ev.target.value.toUpperCase())} required />
                    </Field>
                    <Field label="Internal name" error={e.name}>
                        <input className="input" value={form.data.name} onChange={(ev) => form.setData('name', ev.target.value)} required />
                    </Field>
                    <Field label="Type">
                        <Select value={form.data.type} onChange={(v) => form.setData('type', v)} options={types} />
                    </Field>
                    <Field label={form.data.type === 'PERCENT' ? 'Percent off' : 'Amount off (₦)'} error={e.value}>
                        <input className="input" inputMode="decimal" value={form.data.value} onChange={(ev) => form.setData('value', ev.target.value)} required />
                    </Field>
                    <Field label="Minimum spend (₦)" error={e.min_subtotal}>
                        <input className="input" inputMode="decimal" value={form.data.min_subtotal} onChange={(ev) => form.setData('min_subtotal', ev.target.value)} />
                    </Field>
                    <Field label="Max discount (₦)" error={e.max_discount}>
                        <input className="input" inputMode="decimal" value={form.data.max_discount} onChange={(ev) => form.setData('max_discount', ev.target.value)} />
                    </Field>
                    <Field label="Starts">
                        <input className="input" type="datetime-local" value={form.data.starts_at} onChange={(ev) => form.setData('starts_at', ev.target.value)} />
                    </Field>
                    <Field label="Ends" error={e.ends_at}>
                        <input className="input" type="datetime-local" value={form.data.ends_at} onChange={(ev) => form.setData('ends_at', ev.target.value)} />
                    </Field>
                    <Field label="Total uses (blank = unlimited)">
                        <input className="input" type="number" min={1} value={form.data.usage_limit} onChange={(ev) => form.setData('usage_limit', ev.target.value)} />
                    </Field>
                    <Field label="Uses per customer">
                        <input className="input" type="number" min={1} value={form.data.per_user_limit} onChange={(ev) => form.setData('per_user_limit', ev.target.value)} />
                    </Field>
                </div>
                <Toggle checked={form.data.is_active} onChange={(v) => form.setData('is_active', v)} label="Active" />
                <Btn disabled={form.processing} className="w-full">
                    Save
                </Btn>
            </form>
        </Modal>
    );
}
