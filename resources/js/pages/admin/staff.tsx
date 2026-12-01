import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, Field, Modal, Table, Toggle } from '@/components/admin/ui';
import { useForm } from '@inertiajs/react';
import { useState } from 'react';

interface Staff {
    id: string;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    roles: string[];
    last_login: string | null;
}
interface Role {
    value: string;
    label: string;
    description: string;
    permissions: string[];
}

export default function StaffPage({ staff, roles, me }: { staff: Staff[]; roles: Role[]; me: string }) {
    const [editing, setEditing] = useState<Staff | null>(null);
    const [creating, setCreating] = useState(false);
    const label = (r: string) => roles.find((x) => x.value === r)?.label ?? r;

    return (
        <AdminPage title="Staff & roles" breadcrumbs={[{ title: 'Staff', href: '#' }]} actions={<Btn onClick={() => setCreating(true)}>Add staff member</Btn>}>
            <Table head={['Name', 'Roles', 'Last sign-in', 'Status', '']}>
                {staff.map((s) => (
                    <tr key={s.id}>
                        <td className="p-3">
                            <p className="font-medium">
                                {s.name} {s.id === me && <span className="text-muted-foreground text-xs">(you)</span>}
                            </p>
                            <p className="text-muted-foreground text-xs">{s.email}</p>
                        </td>
                        <td className="p-3 text-xs">{s.roles.map(label).join(', ')}</td>
                        <td className="text-muted-foreground p-3 text-xs">{s.last_login ?? 'Never'}</td>
                        <td className="p-3">
                            <StatusPill value={s.is_active ? 'PUBLISHED' : 'REJECTED'} />
                        </td>
                        <td className="p-3 text-right">
                            <button className="text-xs underline" onClick={() => setEditing(s)}>
                                Edit access
                            </button>
                        </td>
                    </tr>
                ))}
            </Table>
            <details className="bg-card rounded-xl border p-4 text-sm">
                <summary className="cursor-pointer font-semibold">What each role can do</summary>
                <ul className="mt-3 space-y-3">
                    {roles.map((r) => (
                        <li key={r.value}>
                            <p className="font-medium">{r.label}</p>
                            <p className="text-muted-foreground text-xs">{r.description}</p>
                            <p className="mt-1 text-[11px]">{r.permissions.join(' · ')}</p>
                        </li>
                    ))}
                </ul>
            </details>
            {creating && <CreateStaff roles={roles} onClose={() => setCreating(false)} />}
            {editing && <EditStaff staff={editing} roles={roles} onClose={() => setEditing(null)} />}
        </AdminPage>
    );
}

function RolePicker({ roles, value, onChange }: { roles: Role[]; value: string[]; onChange: (v: string[]) => void }) {
    return (
        <div className="space-y-1.5">
            {roles.map((r) => (
                <label key={r.value} className="flex cursor-pointer items-start gap-2 text-sm">
                    <input type="checkbox" className="mt-1" checked={value.includes(r.value)} onChange={(e) => onChange(e.target.checked ? [...value, r.value] : value.filter((v) => v !== r.value))} />
                    <span>
                        {r.label}
                        <span className="text-muted-foreground block text-xs">{r.description}</span>
                    </span>
                </label>
            ))}
        </div>
    );
}

function CreateStaff({ roles, onClose }: { roles: Role[]; onClose: () => void }) {
    const form = useForm<{ name: string; email: string; phone: string; roles: string[] }>({ name: '', email: '', phone: '', roles: [] });
    return (
        <Modal open onClose={onClose} title="Add staff member">
            <form
                className="space-y-3"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.post(route('admin.staff.store'), { onSuccess: onClose });
                }}
            >
                <Field label="Full name" error={form.errors.name}>
                    <input className="input" value={form.data.name} onChange={(e) => form.setData('name', e.target.value)} required />
                </Field>
                <Field label="Work email" error={form.errors.email}>
                    <input className="input" type="email" value={form.data.email} onChange={(e) => form.setData('email', e.target.value)} required />
                </Field>
                <Field label="Phone">
                    <input className="input" value={form.data.phone} onChange={(e) => form.setData('phone', e.target.value)} />
                </Field>
                <Field label="Roles" error={form.errors.roles}>
                    <RolePicker roles={roles} value={form.data.roles} onChange={(v) => form.setData('roles', v)} />
                </Field>
                <p className="text-muted-foreground text-xs">They'll receive an email link to set their own password.</p>
                <Btn disabled={form.processing || form.data.roles.length === 0} className="w-full">
                    Create account
                </Btn>
            </form>
        </Modal>
    );
}

function EditStaff({ staff, roles, onClose }: { staff: Staff; roles: Role[]; onClose: () => void }) {
    const form = useForm<{ roles: string[]; is_active: boolean }>({ roles: staff.roles, is_active: staff.is_active });
    return (
        <Modal open onClose={onClose} title={`Access — ${staff.name}`}>
            <form
                className="space-y-4"
                onSubmit={(e) => {
                    e.preventDefault();
                    form.put(route('admin.staff.update', staff.id), { onSuccess: onClose });
                }}
            >
                <RolePicker roles={roles} value={form.data.roles} onChange={(v) => form.setData('roles', v)} />
                <Toggle checked={form.data.is_active} onChange={(v) => form.setData('is_active', v)} label="Account active (unticking signs them out everywhere)" />
                <Btn disabled={form.processing || form.data.roles.length === 0} className="w-full">
                    Save access
                </Btn>
            </form>
        </Modal>
    );
}
