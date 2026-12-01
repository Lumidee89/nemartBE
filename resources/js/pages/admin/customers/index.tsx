import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Table } from '@/components/admin/ui';
import { Pagination } from '@/components/store/pagination';
import type { PageLink } from '@/types';
import { Link, router } from '@inertiajs/react';
import { useState } from 'react';

interface Row {
    id: string;
    name: string;
    email: string;
    phone: string | null;
    is_active: boolean;
    orders_count: number;
    joined: string;
    last_login: string | null;
}

export default function Customers({ customers, filters }: { customers: { data: Row[]; links: PageLink[] }; filters: { q?: string } }) {
    const [q, setQ] = useState(filters.q ?? '');
    return (
        <AdminPage title="Customers" breadcrumbs={[{ title: 'Customers', href: '#' }]}>
            <form
                onSubmit={(e) => {
                    e.preventDefault();
                    router.get(route('admin.customers.index'), q ? { q } : {}, { preserveState: true });
                }}
                className="max-w-sm"
            >
                <input className="input" placeholder="Search name, email or phone…" value={q} onChange={(e) => setQ(e.target.value)} />
            </form>
            <Table head={['Customer', 'Phone', 'Orders', 'Joined', 'Last sign-in', 'Status']} empty={customers.data.length === 0 && 'No customers found.'}>
                {customers.data.map((c) => (
                    <tr key={c.id} className="hover:bg-muted/40">
                        <td className="p-3">
                            <Link href={route('admin.customers.show', c.id)} className="font-medium hover:underline">
                                {c.name}
                            </Link>
                            <p className="text-muted-foreground text-xs">{c.email}</p>
                        </td>
                        <td className="p-3 text-xs">{c.phone ?? '—'}</td>
                        <td className="p-3 tabular-nums">{c.orders_count}</td>
                        <td className="text-muted-foreground p-3 text-xs">{c.joined}</td>
                        <td className="text-muted-foreground p-3 text-xs">{c.last_login ?? '—'}</td>
                        <td className="p-3">
                            <StatusPill value={c.is_active ? 'PUBLISHED' : 'REJECTED'} />
                        </td>
                    </tr>
                ))}
            </Table>
            <Pagination links={customers.links} />
        </AdminPage>
    );
}
