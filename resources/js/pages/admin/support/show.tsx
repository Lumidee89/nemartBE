import { AdminPage, Panel } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, Field, Select } from '@/components/admin/ui';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';
import { Link, useForm } from '@inertiajs/react';

interface Props {
    case: {
        id: string;
        reference: string;
        type: string;
        status: string;
        resolution: string | null;
        assigned_to: string | null;
        subject: string;
        customer: { id: string; name: string; email: string; phone: string | null };
        order: { id: string; reference: string; delivered_at: string | null } | null;
        item: string | null;
        messages: { id: string; body: string; from_staff: boolean; author: string | null; at: string }[];
        created_at: string;
    };
    statuses: Option[];
    resolutions: Option[];
    staff: { id: string; name: string }[];
}

export default function SupportShow({ case: c, statuses, resolutions, staff }: Props) {
    const reply = useForm({ body: '' });
    const update = useForm({ status: c.status, resolution: c.resolution ?? '', assigned_to: c.assigned_to ?? '' });

    return (
        <AdminPage
            title={c.subject}
            breadcrumbs={[
                { title: 'Support', href: route('admin.support.index') },
                { title: c.reference, href: '#' },
            ]}
            actions={<StatusPill value={c.status} />}
        >
            <div className="grid gap-6 xl:grid-cols-[1fr_340px]">
                <Panel title="Conversation">
                    <ol className="space-y-3">
                        {c.messages.map((m) => (
                            <li key={m.id} className={cn('max-w-[85%] rounded-xl p-3 text-sm', m.from_staff ? 'bg-ink ml-auto text-white' : 'bg-muted')}>
                                <p className="whitespace-pre-line">{m.body}</p>
                                <p className={cn('mt-1 text-[11px]', m.from_staff ? 'text-white/60' : 'text-muted-foreground')}>
                                    {m.author} · {m.at}
                                </p>
                            </li>
                        ))}
                    </ol>
                    <form
                        className="mt-4 space-y-2 border-t pt-4"
                        onSubmit={(e) => {
                            e.preventDefault();
                            reply.post(route('admin.support.reply', c.id), { preserveScroll: true, onSuccess: () => reply.reset() });
                        }}
                    >
                        <textarea rows={3} className="input h-auto py-2" placeholder="Reply to the customer (they'll be notified)…" value={reply.data.body} onChange={(e) => reply.setData('body', e.target.value)} required />
                        <Btn disabled={reply.processing}>Send reply</Btn>
                    </form>
                </Panel>
                <div className="space-y-6">
                    <Panel title="Case">
                        <dl className="space-y-1.5 text-sm">
                            <p>
                                <span className="text-muted-foreground">Type:</span> {c.type.toLowerCase()}
                            </p>
                            <p>
                                <span className="text-muted-foreground">Customer:</span>{' '}
                                <Link href={route('admin.customers.show', c.customer.id)} className="underline">
                                    {c.customer.name}
                                </Link>
                            </p>
                            <p className="text-muted-foreground text-xs">
                                {c.customer.email} {c.customer.phone && `· ${c.customer.phone}`}
                            </p>
                            {c.order && (
                                <p>
                                    <span className="text-muted-foreground">Order:</span>{' '}
                                    <Link href={route('admin.orders.show', c.order.id)} className="underline">
                                        {c.order.reference}
                                    </Link>
                                    {c.order.delivered_at && <span className="text-muted-foreground text-xs"> · delivered {c.order.delivered_at}</span>}
                                </p>
                            )}
                            {c.item && <p className="text-xs">{c.item}</p>}
                            <p className="text-muted-foreground text-xs">Opened {c.created_at}</p>
                        </dl>
                    </Panel>
                    <Panel title="Manage">
                        <form
                            className="space-y-3"
                            onSubmit={(e) => {
                                e.preventDefault();
                                update.transform((d) => ({ ...d, resolution: d.resolution || null, assigned_to: d.assigned_to || null }));
                                update.patch(route('admin.support.update', c.id), { preserveScroll: true });
                            }}
                        >
                            <Field label="Status">
                                <Select value={update.data.status} onChange={(v) => update.setData('status', v)} options={statuses} />
                            </Field>
                            {c.type !== 'SUPPORT' && (
                                <Field label="Resolution">
                                    <Select value={update.data.resolution} onChange={(v) => update.setData('resolution', v)} options={resolutions} placeholder="— Not decided —" />
                                </Field>
                            )}
                            <Field label="Assigned to">
                                <Select value={update.data.assigned_to} onChange={(v) => update.setData('assigned_to', v)} options={staff.map((s) => ({ value: s.id, label: s.name }))} placeholder="Unassigned" />
                            </Field>
                            {update.data.resolution === 'REFUND' && c.order && (
                                <p className="text-xs text-amber-700">
                                    Issue the refund from the{' '}
                                    <Link href={route('admin.orders.show', c.order.id)} className="underline">
                                        order page
                                    </Link>{' '}
                                    (Finance permission required).
                                </p>
                            )}
                            <Btn disabled={update.processing} className="w-full">
                                Update case
                            </Btn>
                        </form>
                    </Panel>
                </div>
            </div>
        </AdminPage>
    );
}
