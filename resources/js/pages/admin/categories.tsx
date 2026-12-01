import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, Field, Modal, Select, Toggle } from '@/components/admin/ui';
import type { Option } from '@/types';
import { router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { useState } from 'react';

interface Cat {
    id: string;
    name: string;
    slug: string;
    description?: string | null;
    icon?: string | null;
    sort_order: number;
    is_active: boolean;
    products_count: number;
    regulatory_class: string;
    parent_id?: string | null;
    children?: Cat[];
}

const ICONS = ['cctv', 'plane', 'fingerprint', 'fence', 'map-pin', 'network', 'cpu', 'sun', 'shield', 'siren'];

export default function Categories({ categories, regulatory }: { categories: Cat[]; regulatory: Option[] }) {
    const [editing, setEditing] = useState<Partial<Cat> | null>(null);

    return (
        <AdminPage title="Categories" breadcrumbs={[{ title: 'Categories', href: '#' }]} actions={<Btn onClick={() => setEditing({ regulatory_class: 'STANDARD', is_active: true, sort_order: 0 })}><Plus className="mr-1 inline size-4" />New category</Btn>}>
            <div className="space-y-3">
                {categories.map((c) => (
                    <div key={c.id} className="bg-card rounded-xl border">
                        <div className="flex flex-wrap items-center justify-between gap-2 p-4">
                            <div>
                                <p className="font-semibold">
                                    {c.name} {!c.is_active && <StatusPill value="ARCHIVED" />}
                                </p>
                                <p className="text-muted-foreground text-xs">
                                    /{c.slug} · {c.products_count} direct products · {c.children?.length ?? 0} subcategories
                                </p>
                            </div>
                            <div className="flex items-center gap-2">
                                <StatusPill value={c.regulatory_class} />
                                <Btn variant="outline" onClick={() => setEditing({ parent_id: c.id, regulatory_class: c.regulatory_class, is_active: true, sort_order: (c.children?.length ?? 0) + 1 })}>
                                    + Sub
                                </Btn>
                                <Btn variant="outline" onClick={() => setEditing(c)}>
                                    Edit
                                </Btn>
                            </div>
                        </div>
                        {(c.children?.length ?? 0) > 0 && (
                            <ul className="divide-y border-t">
                                {c.children!.map((s) => (
                                    <li key={s.id} className="flex items-center justify-between gap-2 px-4 py-2 pl-8 text-sm">
                                        <span>
                                            {s.name} <span className="text-muted-foreground text-xs">· {s.products_count} products</span> {!s.is_active && <StatusPill value="ARCHIVED" />}
                                        </span>
                                        <span className="flex gap-2">
                                            <button className="text-xs underline" onClick={() => setEditing({ ...s, parent_id: c.id })}>
                                                Edit
                                            </button>
                                            <button className="text-xs text-red-600 underline" onClick={() => confirm(`Delete ${s.name}?`) && router.delete(route('admin.categories.destroy', s.id), { preserveScroll: true })}>
                                                Delete
                                            </button>
                                        </span>
                                    </li>
                                ))}
                            </ul>
                        )}
                    </div>
                ))}
            </div>
            {editing && <CategoryForm initial={editing} parents={categories} regulatory={regulatory} onClose={() => setEditing(null)} />}
        </AdminPage>
    );
}

function CategoryForm({ initial, parents, regulatory, onClose }: { initial: Partial<Cat>; parents: Cat[]; regulatory: Option[]; onClose: () => void }) {
    const form = useForm({
        name: initial.name ?? '',
        parent_id: initial.parent_id ?? '',
        description: initial.description ?? '',
        icon: initial.icon ?? '',
        regulatory_class: initial.regulatory_class ?? 'STANDARD',
        sort_order: initial.sort_order ?? 0,
        is_active: initial.is_active ?? true,
    });
    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({ ...d, parent_id: d.parent_id || null }));
        const opts = { preserveScroll: true, onSuccess: onClose };
        initial.id ? form.put(route('admin.categories.update', initial.id), opts) : form.post(route('admin.categories.store'), opts);
    };

    return (
        <Modal open onClose={onClose} title={initial.id ? 'Edit category' : 'New category'}>
            <form onSubmit={submit} className="space-y-3">
                <Field label="Name" error={form.errors.name}>
                    <input className="input" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                </Field>
                <Field label="Parent" error={form.errors.parent_id}>
                    <Select value={form.data.parent_id} onChange={(v) => form.setData('parent_id', v)} options={parents.filter((p) => p.id !== initial.id).map((p) => ({ value: p.id, label: p.name }))} placeholder="— Top-level category —" />
                </Field>
                <Field label="Description">
                    <textarea rows={2} className="input h-auto py-2" value={form.data.description} onChange={(e) => form.setData('description', e.target.value)} />
                </Field>
                <div className="grid grid-cols-3 gap-3">
                    <Field label="Regulatory class">
                        <Select value={form.data.regulatory_class} onChange={(v) => form.setData('regulatory_class', v)} options={regulatory} />
                    </Field>
                    <Field label="Icon">
                        <Select value={form.data.icon} onChange={(v) => form.setData('icon', v)} options={ICONS.map((i) => ({ value: i, label: i }))} placeholder="None" />
                    </Field>
                    <Field label="Sort order">
                        <input type="number" min={0} className="input" value={form.data.sort_order} onChange={(e) => form.setData('sort_order', Number(e.target.value))} />
                    </Field>
                </div>
                <Toggle checked={form.data.is_active} onChange={(v) => form.setData('is_active', v)} label="Visible on the storefront" />
                <Btn disabled={form.processing} className="w-full">
                    Save
                </Btn>
            </form>
        </Modal>
    );
}
