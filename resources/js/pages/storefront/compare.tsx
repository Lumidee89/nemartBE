import { ArrowButton } from '@/components/store/arrow-button';
import { AvailabilityBadge } from '@/components/store/availability-badge';
import { ProductVisual } from '@/components/store/product-visual';
import { useCompare } from '@/hooks/use-compare';
import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import type { Product } from '@/types';
import { Link, router } from '@inertiajs/react';
import { X } from 'lucide-react';
import { useEffect } from 'react';

export default function Compare({ products }: { products: Product[] }) {
    const compare = useCompare();

    // Keep the server-rendered set in sync with the browser's compare list.
    useEffect(() => {
        const serverIds = products.map((p) => p.id).sort().join(',');
        const localIds = [...compare.ids].sort().join(',');
        if (compare.ids.length && serverIds !== localIds) {
            router.get(route('compare'), { ids: compare.ids }, { replace: true, preserveScroll: true });
        }
    }, [compare.ids, products]);

    const specNames = [...new Set(products.flatMap((p) => (p.specifications ?? []).map((s) => s.name)))];
    const spec = (p: Product, name: string) => {
        const s = p.specifications?.find((x) => x.name === name);
        return s ? `${s.value}${s.unit ? ` ${s.unit}` : ''}` : '—';
    };

    return (
        <StoreLayout title="Compare products">
            <div className="mx-auto max-w-7xl px-4 pt-10 sm:px-6">
                <p className="eyebrow">Side by side</p>
                <h1 className="font-display mt-1 text-5xl font-bold uppercase">Compare</h1>

                {products.length === 0 ? (
                    <div className="mt-10 rounded-3xl bg-white p-12 text-center">
                        <p className="text-muted-foreground text-sm">Use the compare icon on any product card to add up to {compare.max} products.</p>
                        <ArrowButton href={route('shop')} className="mt-6">
                            Browse products
                        </ArrowButton>
                    </div>
                ) : (
                    <div className="mt-8 overflow-x-auto rounded-3xl bg-white">
                        <table className="w-full min-w-[640px] text-sm">
                            <thead>
                                <tr>
                                    <th className="w-44" />
                                    {products.map((p) => (
                                        <th key={p.id} className="p-4 text-left align-top font-normal">
                                            <div className="relative">
                                                <button onClick={() => compare.toggle(p.id)} className="absolute top-0 right-0 rounded-full p-1 hover:bg-neutral-100" aria-label={`Remove ${p.name}`}>
                                                    <X className="size-4" />
                                                </button>
                                                <div className="bg-canvas aspect-square w-28 rounded-xl">
                                                    <ProductVisual src={p.image} alt={p.name} categorySlug={p.category?.slug} size="sm" />
                                                </div>
                                                <Link href={route('products.show', p.slug)} className="font-display mt-3 block font-semibold uppercase hover:underline">
                                                    {p.name}
                                                </Link>
                                                <p className="mt-1 text-base font-bold">{formatMoney(p.price, p.currency)}</p>
                                            </div>
                                        </th>
                                    ))}
                                </tr>
                            </thead>
                            <tbody>
                                <Row label="Brand" values={products.map((p) => p.brand?.name ?? '—')} />
                                <Row label="Model" values={products.map((p) => p.model ?? '—')} />
                                <tr className="border-t">
                                    <td className="text-muted-foreground p-4">Availability</td>
                                    {products.map((p) => (
                                        <td key={p.id} className="p-4">
                                            <AvailabilityBadge status={p.availability} label={p.availability_label} leadTime={p.lead_time_days} />
                                        </td>
                                    ))}
                                </tr>
                                <Row label="Warranty" values={products.map((p) => (p.warranty_months ? `${p.warranty_months} months` : '—'))} />
                                <Row label="Rating" values={products.map((p) => (p.rating.count ? `${p.rating.average.toFixed(1)} (${p.rating.count})` : '—'))} />
                                {specNames.map((name) => (
                                    <Row key={name} label={name} values={products.map((p) => spec(p, name))} />
                                ))}
                            </tbody>
                        </table>
                    </div>
                )}
            </div>
        </StoreLayout>
    );
}

function Row({ label, values }: { label: string; values: string[] }) {
    return (
        <tr className="border-t">
            <td className="text-muted-foreground p-4">{label}</td>
            {values.map((v, i) => (
                <td key={i} className="p-4 font-medium">
                    {v}
                </td>
            ))}
        </tr>
    );
}
