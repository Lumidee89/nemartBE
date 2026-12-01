import { AvailabilityBadge } from '@/components/store/availability-badge';
import { ProductCard } from '@/components/store/product-card';
import { ProductVisual } from '@/components/store/product-visual';
import { useCompare } from '@/hooks/use-compare';
import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Product } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import { FileText, GitCompareArrows, Minus, Plus, ShieldCheck, Star, Truck, Wrench } from 'lucide-react';
import { useMemo, useState } from 'react';

interface Props {
    product: Product;
    breadcrumbs: { name: string; slug: string }[];
    reviews: { id: string; rating: number; title: string | null; body: string | null; author: string; date: string }[];
    related: Product[];
    canReview: boolean;
}

export default function ProductPage({ product, breadcrumbs, reviews, related, canReview }: Props) {
    const compare = useCompare();
    const [qty, setQty] = useState(1);
    const [active, setActive] = useState(0);
    const [busy, setBusy] = useState(false);
    const images = product.images ?? [];
    const maxQty = product.stock_available ?? 999;

    const specGroups = useMemo(() => {
        const groups = new Map<string, NonNullable<Product['specifications']>>();
        (product.specifications ?? []).forEach((s) => {
            const g = s.group ?? 'General';
            groups.set(g, [...(groups.get(g) ?? []), s]);
        });
        return [...groups.entries()];
    }, [product.specifications]);

    const addToCart = () => {
        setBusy(true);
        router.post(route('cart.items.store'), { product_id: product.id, quantity: qty }, { preserveScroll: true, onFinish: () => setBusy(false) });
    };

    return (
        <StoreLayout title={product.name}>
            <div className="mx-auto max-w-7xl px-4 pt-8 sm:px-6">
                <nav className="text-muted-foreground text-xs">
                    <Link href={route('home')}>Home</Link>
                    {breadcrumbs.map((b) => (
                        <span key={b.slug}>
                            {' / '}
                            <Link href={route('categories.show', b.slug)}>{b.name}</Link>
                        </span>
                    ))}
                </nav>

                <div className="mt-6 grid gap-10 lg:grid-cols-2">
                    {/* Gallery */}
                    <div>
                        <div className="relative aspect-square overflow-hidden rounded-3xl bg-white">
                            {product.badge && <span className="bg-ink text-brand absolute top-5 left-5 z-10 rounded-full px-3 py-1 text-xs font-semibold">{product.badge}</span>}
                            <ProductVisual src={images[active]?.url ?? product.image} alt={product.name} categorySlug={product.category?.slug} size="lg" className="p-10" />
                        </div>
                        {images.length > 1 && (
                            <div className="mt-3 flex gap-2 overflow-x-auto">
                                {images.map((img, i) => (
                                    <button key={img.url} onClick={() => setActive(i)} className={cn('size-20 shrink-0 overflow-hidden rounded-xl bg-white p-2', i === active && 'ring-ink ring-2')}>
                                        <img src={img.url} alt={img.alt ?? ''} className="h-full w-full object-contain" />
                                    </button>
                                ))}
                            </div>
                        )}
                    </div>

                    {/* Buy box */}
                    <div>
                        <p className="eyebrow">{product.brand?.name ?? 'NEMART'}</p>
                        <h1 className="font-display mt-2 text-4xl leading-tight font-bold uppercase sm:text-5xl">{product.name}</h1>
                        <p className="text-muted-foreground mt-2 text-sm">
                            {product.model && <>Model {product.model} · </>}SKU {product.sku}
                        </p>

                        <div className="mt-4 flex flex-wrap items-center gap-3">
                            <AvailabilityBadge status={product.availability} label={product.availability_label} leadTime={product.lead_time_days} />
                            {product.rating.count > 0 && (
                                <span className="inline-flex items-center gap-1 text-sm">
                                    <Star className="size-4 fill-amber-400 text-amber-400" /> {product.rating.average.toFixed(1)}
                                    <span className="text-muted-foreground">({product.rating.count})</span>
                                </span>
                            )}
                        </div>

                        <div className="mt-6 flex items-end gap-3">
                            <p className="text-4xl font-bold tracking-tight">{formatMoney(product.price, product.currency)}</p>
                            {product.compare_at_price && <p className="pb-1 text-neutral-400 line-through">{formatMoney(product.compare_at_price, product.currency)}</p>}
                        </div>

                        {product.short_description && <p className="text-ink/75 mt-5 leading-relaxed">{product.short_description}</p>}

                        {product.regulatory_class !== 'STANDARD' && (
                            <div className="mt-6 flex gap-3 rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                                <ShieldCheck className="mt-0.5 size-5 shrink-0" />
                                <p>
                                    <strong>Regulated item.</strong> Listing approved by NEMTEK Compliance. Fulfilment may require buyer verification (End-User Certificate / licence)
                                    under applicable Nigerian regulations.
                                </p>
                            </div>
                        )}

                        <div className="mt-8 flex flex-wrap items-center gap-3">
                            <div className="flex h-12 items-center rounded-full border bg-white">
                                <button className="px-4 disabled:opacity-30" onClick={() => setQty((q) => Math.max(1, q - 1))} disabled={qty <= 1} aria-label="Decrease quantity">
                                    <Minus className="size-4" />
                                </button>
                                <span className="w-8 text-center font-semibold tabular-nums">{qty}</span>
                                <button className="px-4 disabled:opacity-30" onClick={() => setQty((q) => Math.min(maxQty, q + 1))} disabled={qty >= maxQty} aria-label="Increase quantity">
                                    <Plus className="size-4" />
                                </button>
                            </div>
                            <button
                                onClick={addToCart}
                                disabled={!product.is_purchasable || busy}
                                className="bg-ink hover:bg-ink-700 h-12 flex-1 rounded-full px-8 text-sm font-semibold text-white transition disabled:cursor-not-allowed disabled:opacity-40"
                            >
                                {product.is_purchasable ? 'Add to Cart' : 'Unavailable'}
                            </button>
                            <button
                                onClick={() => compare.toggle(product.id)}
                                className={cn('flex size-12 items-center justify-center rounded-full border transition', compare.has(product.id) ? 'bg-ink text-brand border-ink' : 'bg-white')}
                                aria-label="Toggle compare"
                                title="Compare"
                            >
                                <GitCompareArrows className="size-5" />
                            </button>
                        </div>
                        {!product.is_purchasable && <p className="mt-3 text-sm text-red-600">{product.purchase_blockers[0]}</p>}

                        <Link href={route('rfq.create', { product: product.slug })} className="mt-4 inline-flex items-center gap-2 text-sm font-semibold underline-offset-4 hover:underline">
                            <FileText className="size-4" /> Buying in bulk? Request a quotation
                        </Link>

                        <div className="mt-8 grid grid-cols-3 gap-3 border-t pt-6 text-xs">
                            <Perk icon={Truck} title={product.availability === 'AVAILABLE_ON_ORDER' ? `~${product.lead_time_days} day lead time` : 'Ships from Lagos'} />
                            <Perk icon={Wrench} title={product.warranty_months ? `${product.warranty_months}-month warranty` : 'Manufacturer warranty'} />
                            <Perk icon={ShieldCheck} title={product.source === 'NEMTEK_OWNED' ? 'NEMTEK stock' : 'Authorized supplier'} />
                        </div>
                    </div>
                </div>

                {/* Details */}
                <div className="mt-16 grid gap-10 lg:grid-cols-[1.4fr_1fr]">
                    <section>
                        <h2 className="font-display text-2xl font-bold uppercase">Technical specifications</h2>
                        <div className="mt-4 overflow-hidden rounded-2xl border bg-white">
                            {specGroups.map(([group, specs]) => (
                                <div key={group}>
                                    <p className="bg-canvas px-5 py-2 text-[11px] font-semibold tracking-wider text-neutral-500 uppercase">{group}</p>
                                    <dl>
                                        {specs.map((s) => (
                                            <div key={s.name} className="grid grid-cols-2 border-t px-5 py-3 text-sm first:border-t-0">
                                                <dt className="text-muted-foreground">{s.name}</dt>
                                                <dd className="font-medium">
                                                    {s.value} {s.unit}
                                                </dd>
                                            </div>
                                        ))}
                                    </dl>
                                </div>
                            ))}
                        </div>
                    </section>
                    <section className="space-y-8">
                        <div>
                            <h2 className="font-display text-2xl font-bold uppercase">Overview</h2>
                            <p className="text-ink/75 mt-3 text-sm leading-relaxed whitespace-pre-line">{product.description}</p>
                        </div>
                        {product.warranty_terms && (
                            <div>
                                <h3 className="text-sm font-semibold uppercase">Warranty</h3>
                                <p className="text-muted-foreground mt-1 text-sm">{product.warranty_terms}</p>
                            </div>
                        )}
                        <div>
                            <h3 className="text-sm font-semibold uppercase">Reviews</h3>
                            {canReview && <ReviewForm slug={product.slug} />}
                            {reviews.length === 0 ? (
                                <p className="text-muted-foreground mt-1 text-sm">No reviews yet. Verified purchasers can review after delivery.</p>
                            ) : (
                                <ul className="mt-3 space-y-4">
                                    {reviews.map((r) => (
                                        <li key={r.id} className="rounded-xl bg-white p-4 text-sm">
                                            <p className="font-semibold">
                                                {'★'.repeat(r.rating)} {r.title}
                                            </p>
                                            <p className="text-muted-foreground mt-1">{r.body}</p>
                                            <p className="mt-2 text-xs text-neutral-400">
                                                {r.author} · {r.date}
                                            </p>
                                        </li>
                                    ))}
                                </ul>
                            )}
                        </div>
                    </section>
                </div>

                {related.length > 0 && (
                    <section className="mt-20">
                        <p className="eyebrow">You may also need</p>
                        <h2 className="font-display mt-1 text-3xl font-bold uppercase">Related products</h2>
                        <div className="mt-6 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                            {related.map((p) => (
                                <ProductCard key={p.id} product={p} />
                            ))}
                        </div>
                    </section>
                )}
            </div>
        </StoreLayout>
    );
}

function ReviewForm({ slug }: { slug: string }) {
    const form = useForm({ rating: 5, title: '', body: '' });
    const [open, setOpen] = useState(false);
    if (!open) {
        return (
            <button onClick={() => setOpen(true)} className="mt-2 text-sm font-semibold underline">
                Write a review
            </button>
        );
    }
    return (
        <form
            className="mt-3 space-y-2 rounded-xl bg-white p-4"
            onSubmit={(e) => {
                e.preventDefault();
                form.post(route('reviews.store', slug), { preserveScroll: true, onSuccess: () => setOpen(false) });
            }}
        >
            <div className="flex gap-1" role="radiogroup" aria-label="Rating">
                {[1, 2, 3, 4, 5].map((n) => (
                    <button key={n} type="button" role="radio" aria-checked={form.data.rating === n} aria-label={`${n} star${n > 1 ? 's' : ''}`} onClick={() => form.setData('rating', n)} className="text-2xl text-amber-400">
                        {n <= form.data.rating ? '★' : '☆'}
                    </button>
                ))}
            </div>
            <input className="input" placeholder="Title (optional)" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} />
            <textarea rows={3} className="input h-auto py-2" placeholder="What did you think?" value={form.data.body} onChange={(e) => form.setData('body', e.target.value)} />
            <button disabled={form.processing} className="bg-ink rounded-full px-5 py-2 text-sm font-semibold text-white disabled:opacity-50">
                Submit review
            </button>
        </form>
    );
}

function Perk({ icon: Icon, title }: { icon: React.ComponentType<{ className?: string }>; title: string }) {
    return (
        <div className="flex flex-col items-start gap-2">
            <span className="bg-ink text-brand flex size-8 items-center justify-center rounded-full">
                <Icon className="size-4" />
            </span>
            <span className="font-medium">{title}</span>
        </div>
    );
}
