import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { FilterChips, Table } from '@/components/admin/ui';
import { Pagination } from '@/components/store/pagination';
import type { Option, PageLink } from '@/types';
import { Link } from '@inertiajs/react';

interface C {
    id: string;
    reference: string;
    type: string;
    status: string;
    subject: string;
    customer: string;
    order: string | null;
    assignee: string | null;
    messages: number;
    updated: string;
}

export default function SupportIndex({ cases, filters, statuses, types }: { cases: { data: C[]; links: PageLink[] }; filters: { status: string; type?: string }; statuses: Option[]; types: Option[] }) {
    return (
        <AdminPage title="Support, warranty & returns" breadcrumbs={[{ title: 'Support', href: '#' }]}>
            <div className="flex flex-col gap-2">
                <FilterChips value={filters.status} options={[{ value: 'OPEN_ALL', label: 'All open' }, ...statuses, { value: 'ALL', label: 'Everything' }]} routeName="admin.support.index" extra={{ type: filters.type }} />
                <FilterChips value={filters.type ?? ''} options={[{ value: '', label: 'All types' }, ...types]} routeName="admin.support.index" param="type" extra={{ status: filters.status }} />
            </div>
            <Table head={['Case', 'Customer', 'Order', 'Assignee', 'Status', 'Updated']} minWidth={820} empty={cases.data.length === 0 && 'No cases.'}>
                {cases.data.map((c) => (
                    <tr key={c.id} className="hover:bg-muted/40">
                        <td className="p-3">
                            <Link href={route('admin.support.show', c.id)} className="font-medium hover:underline">
                                {c.subject}
                            </Link>
                            <p className="text-muted-foreground text-xs">
                                {c.reference} · <StatusPill value={c.type === 'RETURN' ? 'REJECTED' : c.type === 'WARRANTY' ? 'PENDING' : 'DRAFT'} className="!px-1.5" /> {c.type.toLowerCase()} · {c.messages} msg
                            </p>
                        </td>
                        <td className="p-3 text-sm">{c.customer}</td>
                        <td className="p-3 text-xs">{c.order ?? '—'}</td>
                        <td className="p-3 text-xs">{c.assignee ?? 'Unassigned'}</td>
                        <td className="p-3">
                            <StatusPill value={c.status} />
                        </td>
                        <td className="text-muted-foreground p-3 text-xs">{c.updated}</td>
                    </tr>
                ))}
            </Table>
            <Pagination links={cases.links} />
        </AdminPage>
    );
}
