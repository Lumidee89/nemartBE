import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, Field, Modal, Table, Toggle } from '@/components/admin/ui';
import { router, useForm } from '@inertiajs/react';
import { useState } from 'react';

interface Brand {
    id: string;
    name: string;
    slug: string;
    website: string | null;
    is_active: boolean;
    products_count: number;
}

export default function Brands({ brands }: { brands: Brand[] }) {
    const [editing, setEditing] = useState<Partial<Brand> | null>(null);
    return (
        <AdminPage title="Brands" breadcrumbs={[{ title: 'Brands', href: '#' }]} actions={<Btn onClick={() => setEditing({ is_active: true })}>New brand</Btn>}>
            <Table head={['Brand', 'Website', 'Products', 'Status', '']} empty={brands.length === 0 && 'No brands yet.'}>
                {brands.map((b) => (
                    <tr key={b.id}>
                        <td className="p-3 font-medium">{b.name}</td>
                        <td className="text-muted-foreground p-3 text-xs">{b.website ?? '—'}</td>
                        <td className="p-3 tabular-nums">{b.products_count}</td>
                        <td className="p-3">
                            <StatusPill value={b.is_active ? 'PUBLISHED' : 'ARCHIVED'} />
                        </td>
                        <td className="space-x-3 p-3 text-right">
                            <button className="text-xs underline" onClick={() => setEditing(b)}>
                                Edit
                            </button>
                            {b.products_count === 0 && (
                                <button className="text-xs text-red-600 underline" onClick={() => confirm(`Delete ${b.name}?`) && router.delete(route('admin.brands.destroy', b.id))}>
                                    Delete
                                </button>
                            )}
                        </td>
                    </tr>
                ))}
            </Table>
            {editing && <BrandForm initial={editing} onClose={() => setEditing(null)} />}
        </AdminPage>
    );
}

function BrandForm({ initial, onClose }: { initial: Partial<Brand>; onClose: () => void }) {
    const form = useForm({ name: initial.name ?? '', website: initial.website ?? '', is_active: initial.is_active ?? true });
    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, website: d.website || null }));
        initial.id ? form.put(route('admin.brands.update', initial.id), { onSuccess: onClose }) : form.post(route('admin.brands.store'), { onSuccess: onClose });
    };
    return (
        <Modal open onClose={onClose} title={initial.id ? 'Edit brand' : 'New brand'}>
            <form onSubmit={submit} className="space-y-3">
                <Field label="Name" error={form.errors.name}>
                    <input className="input" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                </Field>
                <Field label="Website" error={form.errors.website}>
                    <input className="input" type="url" placeholder="https://" value={form.data.website} onChange={(e) => form.setData('website', e.target.value)} />
                </Field>
                <Toggle checked={form.data.is_active} onChange={(v) => form.setData('is_active', v)} label="Active" />
                <Btn disabled={form.processing} className="w-full">
                    Save
                </Btn>
            </form>
        </Modal>
    );
}
