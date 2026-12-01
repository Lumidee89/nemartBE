import { Pagination } from '@/components/store/pagination';
import { ProductCard } from '@/components/store/product-card';
import StoreLayout from '@/layouts/store-layout';
import { cn } from '@/lib/utils';
import type { Option, Paginated, Product } from '@/types';
import { Link, router } from '@inertiajs/react';
import { ShieldAlert, SlidersHorizontal, X } from 'lucide-react';
import { useState } from 'react';

interface Filters {
    q?: string;
    category?: string | null;
    brand?: string[] | string;
    availability?: string[] | string;
    min_price?: string;
    max_price?: string;
    sort?: string;
}

interface Props {
    products: Paginated<Product>;
    filters: Filters;
    category: null | {
        name: string;
        slug: string;
        description: string | null;
        regulatory_class: string;
        parent: { name: string; slug: string } | null;
        children: { name: string; slug: string }[];
    };
    brands: { name: string; slug: string }[];
    availabilityOptions: Option[];
    sortOptions: Option[];
}

const asArray = (v?: string[] | string) => (Array.isArray(v) ? v : v ? [v] : []);

export default function Catalog({ products, filters, category, brands, availabilityOptions, sortOptions }: Props) {
    const [showFilters, setShowFilters] = useState(false);
    const [price, setPrice] = useState({ min: filters.min_price ?? '', max: filters.max_price ?? '' });

    const baseUrl = category ? route('categories.show', category.slug) : route('shop');

    const apply = (patch: Partial<Filters>) => {
        const next: Record<string, unknown> = { ...filters, ...patch };
        delete next.category;
        if (!category && filters.category) next.category = filters.category;
        Object.keys(next).forEach((k) => (next[k] === '' || next[k] == null || (Array.isArray(next[k]) && !(next[k] as unknown[]).length)) && delete next[k]);
        router.get(baseUrl, next as Record<string, string>, { preserveState: true, preserveScroll: true });
    };

    const toggleIn = (key: 'brand' | 'availability', value: string) => {
        const current = asArray(filters[key]);
        apply({ [key]: current.includes(value) ? current.filter((v) => v !== value) : [...current, value] });
    };

    const total = products.meta?.total ?? products.data.length;
    const title = category?.name ?? (filters.q ? `Results for “${filters.q}”` : 'All Products');

    const sidebar = (
        <div className="space-y-8">
            {category && category.children.length > 0 && (
                <FilterGroup title="Subcategories">
                    <ul className="space-y-1.5 text-sm">
                        {category.children.map((c) => (
                            <li key={c.slug}>
                                <Link href={route('categories.show', c.slug)} className="hover:text-brand-600 text-neutral-700">
                                    {c.name}
                                </Link>
                            </li>
                        ))}
                    </ul>
                </FilterGroup>
            )}
            <FilterGroup title="Availability">
                {availabilityOptions.map((o) => (
                    <Check key={o.value} label={o.label} checked={asArray(filters.availability).includes(o.value)} onChange={() => toggleIn('availability', o.value)} />
                ))}
            </FilterGroup>
            <FilterGroup title="Price (₦)">
                <form
                    className="flex items-center gap-2"
                    onSubmit={(e) => {
                        e.preventDefault();
                        apply({ min_price: price.min, max_price: price.max });
                    }}
                >
                    <input inputMode="numeric" value={price.min} onChange={(e) => setPrice({ ...price, min: e.target.value })} placeholder="Min" className="h-9 w-full rounded-lg border bg-white px-2.5 text-sm" />
                    <span className="text-neutral-400">–</span>
                    <input inputMode="numeric" value={price.max} onChange={(e) => setPrice({ ...price, max: e.target.value })} placeholder="Max" className="h-9 w-full rounded-lg border bg-white px-2.5 text-sm" />
                    <button className="bg-ink h-9 rounded-lg px-3 text-xs font-semibold text-white">Go</button>
                </form>
            </FilterGroup>
            <FilterGroup title="Brand">
                <div className="max-h-64 space-y-0.5 overflow-y-auto pr-1">
                    {brands.map((b) => (
                        <Check key={b.slug} label={b.name} checked={asArray(filters.brand).includes(b.slug)} onChange={() => toggleIn('brand', b.slug)} />
                    ))}
                </div>
            </FilterGroup>
        </div>
    );

    const activeChips = [
        ...(filters.q ? [{ label: `“${filters.q}”`, clear: () => apply({ q: '' }) }] : []),
        ...asArray(filters.brand).map((b) => ({ label: brands.find((x) => x.slug === b)?.name ?? b, clear: () => toggleIn('brand', b) })),
        ...asArray(filters.availability).map((a) => ({ label: availabilityOptions.find((x) => x.value === a)?.label ?? a, clear: () => toggleIn('availability', a) })),
        ...(filters.min_price || filters.max_price ? [{ label: `₦${filters.min_price || 0} – ${filters.max_price || '∞'}`, clear: () => apply({ min_price: '', max_price: '' }) }] : []),
    ];

    return (
        <StoreLayout title={title}>
            <div className="mx-auto max-w-7xl px-4 pt-8 sm:px-6">
                <nav className="text-muted-foreground text-xs">
                    <Link href={route('home')}>Home</Link> / <Link href={route('shop')}>Shop</Link>
                    {category?.parent && (
                        <>
                            {' / '}
                            <Link href={route('categories.show', category.parent.slug)}>{category.parent.name}</Link>
                        </>
                    )}
                    {category && <> / <span className="text-ink">{category.name}</span></>}
                </nav>

                <div className="mt-4 flex flex-wrap items-end justify-between gap-4">
                    <div>
                        <p className="eyebrow">{total} products</p>
                        <h1 className="font-display mt-1 text-4xl font-bold uppercase sm:text-5xl">{title}</h1>
                        {category?.description && <p className="text-muted-foreground mt-2 max-w-2xl text-sm">{category.description}</p>}
                    </div>
                    <div className="flex items-center gap-2">
                        <button onClick={() => setShowFilters(true)} className="inline-flex h-10 items-center gap-2 rounded-full border bg-white px-4 text-sm lg:hidden">
                            <SlidersHorizontal className="size-4" /> Filters
                        </button>
                        <select
                            value={filters.sort ?? 'featured'}
                            onChange={(e) => apply({ sort: e.target.value })}
                            className="h-10 rounded-full border bg-white px-4 text-sm"
                            aria-label="Sort products"
                        >
                            {sortOptions.map((o) => (
                                <option key={o.value} value={o.value}>
                                    {o.label}
                                </option>
                            ))}
                        </select>
                    </div>
                </div>

                {category && category.regulatory_class !== 'STANDARD' && (
                    <div className="mt-6 flex items-start gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                        <ShieldAlert className="mt-0.5 size-5 shrink-0" />
                        <p>
                            Items in this category are <strong>regulated</strong>. Products are listed only after NEMTEK compliance approval, and purchases may require End-User
                            Certificates or licences before fulfilment.
                        </p>
                    </div>
                )}

                {activeChips.length > 0 && (
                    <div className="mt-6 flex flex-wrap gap-2">
                        {activeChips.map((c) => (
                            <button key={c.label} onClick={c.clear} className="bg-ink inline-flex items-center gap-1.5 rounded-full px-3 py-1 text-xs text-white">
                                {c.label} <X className="size-3" />
                            </button>
                        ))}
                    </div>
                )}

                <div className="mt-8 grid gap-8 lg:grid-cols-[230px_1fr]">
                    <aside className="hidden lg:block">{sidebar}</aside>

                    <div>
                        {products.data.length === 0 ? (
                            <div className="rounded-3xl border border-dashed bg-white p-12 text-center">
                                <p className="font-display text-2xl font-bold uppercase">No products found</p>
                                <p className="text-muted-foreground mt-2 text-sm">Try removing a filter, or send us an RFQ and we'll source it for you.</p>
                                <Link href={route('rfq.create')} className="bg-ink mt-6 inline-block rounded-full px-5 py-2.5 text-sm font-semibold text-white">
                                    Request a Quote
                                </Link>
                            </div>
                        ) : (
                            <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                {products.data.map((p) => (
                                    <ProductCard key={p.id} product={p} />
                                ))}
                            </div>
                        )}
                        <Pagination links={products.meta?.links} />
                    </div>
                </div>
            </div>

            {showFilters && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <div className="absolute inset-0 bg-black/40" onClick={() => setShowFilters(false)} />
                    <div className="absolute inset-x-0 bottom-0 max-h-[85vh] overflow-y-auto rounded-t-3xl bg-white p-6">
                        <div className="mb-6 flex items-center justify-between">
                            <p className="font-display text-xl font-bold uppercase">Filters</p>
                            <button onClick={() => setShowFilters(false)} aria-label="Close filters">
                                <X className="size-5" />
                            </button>
                        </div>
                        {sidebar}
                    </div>
                </div>
            )}
        </StoreLayout>
    );
}

function FilterGroup({ title, children }: { title: string; children: React.ReactNode }) {
    return (
        <div>
            <p className="mb-3 text-[11px] font-semibold tracking-[0.14em] text-neutral-500 uppercase">{title}</p>
            {children}
        </div>
    );
}

function Check({ label, checked, onChange }: { label: string; checked: boolean; onChange: () => void }) {
    return (
        <label className="flex cursor-pointer items-center gap-2.5 py-1 text-sm">
            <input type="checkbox" checked={checked} onChange={onChange} className="sr-only" />
            <span className={cn('flex size-4 items-center justify-center rounded border transition', checked ? 'bg-ink border-ink' : 'border-neutral-300 bg-white')}>
                {checked && <span className="bg-brand size-1.5 rounded-sm" />}
            </span>
            {label}
        </label>
    );
}
