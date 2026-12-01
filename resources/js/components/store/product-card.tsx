import { formatMoney } from '@/lib/format';
import { cn } from '@/lib/utils';
import type { Product } from '@/types';
import { Link, router } from '@inertiajs/react';
import { ArrowRight, GitCompareArrows, ShieldCheck, Star } from 'lucide-react';
import { useState } from 'react';
import { useCompare } from '@/hooks/use-compare';
import { ProductVisual } from './product-visual';

export function ProductCard({ product, highlighted = false }: { product: Product; highlighted?: boolean }) {
    const compare = useCompare();
    const [adding, setAdding] = useState(false);
    const inCompare = compare.has(product.id);

    const addToCart = () => {
        setAdding(true);
        router.post(route('cart.items.store'), { product_id: product.id, quantity: 1 }, { preserveScroll: true, onFinish: () => setAdding(false) });
    };

    return (
        <article
            className={cn(
                'group relative flex flex-col rounded-2xl border bg-white p-4 transition hover:-translate-y-0.5 hover:shadow-[0_14px_40px_-20px_rgba(0,0,0,0.35)]',
                highlighted ? 'border-brand/70 ring-brand/20 ring-2' : 'border-black/[0.07]',
            )}
        >
            <div className="flex items-start justify-between gap-2">
                <span className="border-brand/60 text-brand-600 min-h-5 rounded-full border px-2.5 py-0.5 text-[10px] font-medium">
                    {product.badge ?? product.brand?.name ?? 'NEMART'}
                </span>
                <button
                    type="button"
                    onClick={() => compare.toggle(product.id)}
                    aria-pressed={inCompare}
                    title={inCompare ? 'Remove from compare' : 'Add to compare'}
                    className={cn('rounded-full p-1.5 transition', inCompare ? 'bg-ink text-brand' : 'text-neutral-400 hover:bg-neutral-100 hover:text-neutral-700')}
                >
                    <GitCompareArrows className="size-3.5" />
                </button>
            </div>

            <Link href={route('products.show', product.slug)} className="block">
                <div className="mx-auto my-3 aspect-[4/3] w-full">
                    <ProductVisual src={product.image} alt={product.name} categorySlug={product.category?.slug} />
                </div>
                <h3 className="font-display line-clamp-1 text-[15px] font-semibold tracking-wide uppercase">{product.name}</h3>
                <p className="text-muted-foreground mt-0.5 line-clamp-1 text-xs">{product.short_description}</p>
            </Link>

            <div className="mt-2 flex items-center gap-2 text-[11px] text-neutral-500">
                {product.rating.count > 0 && (
                    <span className="inline-flex items-center gap-0.5">
                        <Star className="size-3 fill-amber-400 text-amber-400" />
                        {product.rating.average.toFixed(1)}
                    </span>
                )}
                {product.regulatory_class !== 'STANDARD' && (
                    <span className="inline-flex items-center gap-0.5" title="Regulated item — compliance approved; buyer verification may apply">
                        <ShieldCheck className="text-brand-600 size-3" /> Regulated
                    </span>
                )}
                {product.availability === 'AVAILABLE_ON_ORDER' && <span>Ships in ~{product.lead_time_days}d</span>}
                {product.availability === 'LOW_STOCK' && <span className="text-amber-600">Only {product.stock_available} left</span>}
            </div>

            <div className="mt-auto flex items-end justify-between pt-3">
                <div>
                    {product.compare_at_price && <p className="text-[11px] text-neutral-400 line-through">{formatMoney(product.compare_at_price, product.currency)}</p>}
                    <p className="text-lg font-bold tracking-tight">{formatMoney(product.price, product.currency)}</p>
                </div>
                <button
                    type="button"
                    onClick={addToCart}
                    disabled={!product.is_purchasable || adding}
                    aria-label={`Add ${product.name} to cart`}
                    title={product.is_purchasable ? 'Add to cart' : product.purchase_blockers[0]}
                    className={cn(
                        'flex size-9 items-center justify-center rounded-full border transition disabled:cursor-not-allowed disabled:opacity-40',
                        highlighted ? 'bg-ink border-ink text-white' : 'border-black/15 group-hover:bg-ink group-hover:border-ink group-hover:text-white',
                    )}
                >
                    <ArrowRight className={cn('size-4', adding && 'animate-pulse')} />
                </button>
            </div>
        </article>
    );
}
