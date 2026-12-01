import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Pagination } from '@/components/store/pagination';
import { formatMoney } from '@/lib/format';
import type { Option, PageLink, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { Plus, Search } from 'lucide-react';
import { useState } from 'react';

interface Row {
    id: string;
    sku: string;
    name: string;
    model: string | null;
    category: string | null;
    brand: string | null;
    price: string;
    currency: string;
    stock_quantity: number;
    availability: string;
    source: string;
    regulatory_class: string;
    compliance_status: string;
    publication_status: string;
    updated_at: string;
}

interface Props {
    products: { data: Row[]; links: PageLink[]; total: number };
    filters: Record<string, string | undefined>;
    options: Record<'publication' | 'availability' | 'compliance', Option[]>;
}

export default function ProductsIndex({ products, filters, options }: Props) {
    const { auth } = usePage<SharedData>().props;
    const [q, setQ] = useState(filters.q ?? '');
    const apply = (patch: Record<string, string>) => router.get(route('admin.products.index'), { ...filters, ...patch }, { preserveState: true, replace: true });

    return (
        <AdminPage
            title="Products"
            breadcrumbs={[{ title: 'Products', href: route('admin.products.index') }]}
            actions={
                auth.permissions.includes('products.manage') && (
                    <Link href={route('admin.products.create')} className="bg-ink inline-flex items-center gap-2 rounded-lg px-4 py-2 text-sm font-semibold text-white">
                        <Plus className="size-4" /> New product
                    </Link>
                )
            }
        >
            <div className="flex flex-wrap items-center gap-2">
                <form
                    onSubmit={(e) => {
                        e.preventDefault();
                        apply({ q });
                    }}
                    className="relative min-w-60 flex-1"
                >
                    <Search className="text-muted-foreground absolute top-1/2 left-3 size-4 -translate-y-1/2" />
                    <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search name, SKU, model…" className="bg-card h-9 w-full rounded-lg border pr-3 pl-9 text-sm" />
                </form>
                <FilterSelect label="Status" value={filters.status} options={options.publication} onChange={(v) => apply({ status: v })} />
                <FilterSelect label="Availability" value={filters.availability} options={options.availability} onChange={(v) => apply({ availability: v })} />
                <FilterSelect label="Compliance" value={filters.compliance} options={options.compliance} onChange={(v) => apply({ compliance: v })} />
            </div>

            <div className="bg-card overflow-x-auto rounded-xl border">
                <table className="w-full min-w-[900px] text-sm">
                    <thead className="text-muted-foreground border-b text-left text-xs">
                        <tr>
                            <th className="p-3 font-medium">Product</th>
                            <th className="p-3 font-medium">Category</th>
                            <th className="p-3 text-right font-medium">Price</th>
                            <th className="p-3 text-right font-medium">Stock</th>
                            <th className="p-3 font-medium">Availability</th>
                            <th className="p-3 font-medium">Compliance</th>
                            <th className="p-3 font-medium">Status</th>
                            <th className="p-3 font-medium">Updated</th>
                        </tr>
                    </thead>
                    <tbody className="divide-y">
                        {products.data.map((p) => (
                            <tr key={p.id} className="hover:bg-muted/40">
                                <td className="p-3">
                                    <Link href={route('admin.products.edit', p.id)} className="font-medium hover:underline">
                                        {p.name}
                                    </Link>
                                    <p className="text-muted-foreground text-xs">
                                        {p.sku} · {p.brand ?? '—'} · {p.source === 'NEMTEK_OWNED' ? 'Owned' : '3rd-party'}
                                    </p>
                                </td>
                                <td className="text-muted-foreground p-3">{p.category}</td>
                                <td className="p-3 text-right tabular-nums">{formatMoney(p.price, p.currency)}</td>
                                <td className="p-3 text-right tabular-nums">{p.stock_quantity}</td>
                                <td className="p-3">
                                    <StatusPill value={p.availability} />
                                </td>
                                <td className="space-x-1 p-3">
                                    {p.regulatory_class !== 'STANDARD' && <StatusPill value={p.regulatory_class} />}
                                    <StatusPill value={p.compliance_status} />
                                </td>
                                <td className="p-3">
                                    <StatusPill value={p.publication_status} />
                                </td>
                                <td className="text-muted-foreground p-3 text-xs whitespace-nowrap">{p.updated_at}</td>
                            </tr>
                        ))}
                        {products.data.length === 0 && (
                            <tr>
                                <td colSpan={8} className="text-muted-foreground p-10 text-center">
                                    No products match these filters.
                                </td>
                            </tr>
                        )}
                    </tbody>
                </table>
            </div>
            <Pagination links={products.links} />
        </AdminPage>
    );
}

function FilterSelect({ label, value, options, onChange }: { label: string; value?: string; options: Option[]; onChange: (v: string) => void }) {
    return (
        <select aria-label={label} value={value ?? ''} onChange={(e) => onChange(e.target.value)} className="bg-card h-9 rounded-lg border px-3 text-sm">
            <option value="">{label}: All</option>
            {options.map((o) => (
                <option key={o.value} value={o.value}>
                    {o.label}
                </option>
            ))}
        </select>
    );
}
