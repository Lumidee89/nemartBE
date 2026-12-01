import { AdminPage } from '@/components/admin/admin-page';
import { Btn, Field, Modal, Table, Toggle } from '@/components/admin/ui';
import { Pagination } from '@/components/store/pagination';
import type { PageLink, SharedData } from '@/types';
import { Link, router, useForm, usePage } from '@inertiajs/react';
import { BadgeCheck } from 'lucide-react';
import { useState } from 'react';

interface Row {
    id: string;
    name: string;
    contact_name: string | null;
    email: string | null;
    phone: string | null;
    is_verified: boolean;
    supplier_products_count: number;
    procurement_records_count: number;
}

export default function Suppliers({ suppliers, filters }: { suppliers: { data: Row[]; links: PageLink[] }; filters: { q?: string } }) {
    const { auth } = usePage<SharedData>().props;
    const [creating, setCreating] = useState(false);
    const [q, setQ] = useState(filters.q ?? '');

    return (
        <AdminPage title="Suppliers" breadcrumbs={[{ title: 'Suppliers', href: '#' }]} actions={auth.permissions.includes('suppliers.manage') && <Btn onClick={() => setCreating(true)}>New supplier</Btn>}>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    router.get(route('admin.suppliers.index'), q ? { q } : {}, { preserveState: true });
                }}
                className="max-w-sm"
            >
                <input className="input" placeholder="Search suppliers…" value={q} onChange={(e) => setQ(e.target.value)} />
            </form>
            <Table head={['Supplier', 'Contact', 'Products', 'Procurements']} empty={suppliers.data.length === 0 && 'No suppliers yet.'}>
                {suppliers.data.map((s) => (
                    <tr key={s.id} className="hover:bg-muted/40">
                        <td className="p-3">
                            <Link href={route('admin.suppliers.show', s.id)} className="inline-flex items-center gap-1.5 font-medium hover:underline">
                                {s.name} {s.is_verified && <BadgeCheck className="text-brand-600 size-4" aria-label="Verified" />}
                            </Link>
                        </td>
                        <td className="text-muted-foreground p-3 text-xs">
                            {s.contact_name} {s.email && `· ${s.email}`} {s.phone && `· ${s.phone}`}
                        </td>
                        <td className="p-3 tabular-nums">{s.supplier_products_count}</td>
                        <td className="p-3 tabular-nums">{s.procurement_records_count}</td>
                    </tr>
                ))}
            </Table>
            <Pagination links={suppliers.links} />
            {creating && <SupplierForm onClose={() => setCreating(false)} />}
        </AdminPage>
    );
}

export function SupplierForm({ initial, onClose }: { initial?: Record<string, unknown> & { id?: string }; onClose: () => void }) {
    const s = (k: string) => (initial?.[k] as string | null) ?? '';
    const form = useForm({
        name: s('name'),
        registration_number: s('registration_number'),
        contact_name: s('contact_name'),
        email: s('email'),
        phone: s('phone'),
        address: s('address'),
        country: s('country') || 'NG',
        notes: s('notes'),
        is_verified: Boolean(initial?.is_verified),
    });
    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        initial?.id ? form.put(route('admin.suppliers.update', initial.id), { onSuccess: onClose, preserveScroll: true }) : form.post(route('admin.suppliers.store'), { onSuccess: onClose });
    };
    const text = (key: keyof typeof form.data, label: string, type = 'text') => (
        <Field label={label} error={form.errors[key]}>
            <input className="input" type={type} value={form.data[key] as string} onChange={(e) => form.setData(key, e.target.value as never)} required={key === 'name'} />
        </Field>
    );
    return (
        <Modal open onClose={onClose} title={initial?.id ? 'Edit supplier' : 'New supplier'}>
            <form onSubmit={submit} className="space-y-3">
                {text('name', 'Company name')}
                <div className="grid grid-cols-2 gap-3">
                    {text('registration_number', 'RC / registration no.')}
                    {text('country', 'Country (2-letter)')}
                    {text('contact_name', 'Contact person')}
                    {text('phone', 'Phone')}
                </div>
                {text('email', 'Email', 'email')}
                <Field label="Address">
                    <textarea rows={2} className="input h-auto py-2" value={form.data.address} onChange={(e) => form.setData('address', e.target.value)} />
                </Field>
                <Field label="Notes">
                    <textarea rows={2} className="input h-auto py-2" value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} />
                </Field>
                <Toggle checked={form.data.is_verified} onChange={(v) => form.setData('is_verified', v)} label="Supplier verified (documents and authenticity checked)" />
                <Btn disabled={form.processing} className="w-full">
                    Save supplier
                </Btn>
            </form>
        </Modal>
    );
}
