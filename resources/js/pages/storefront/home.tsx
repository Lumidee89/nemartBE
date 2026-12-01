import { ArrowButton } from '@/components/store/arrow-button';
import { CategoryIcon } from '@/components/store/category-icon';
import { HeroDrone } from '@/components/store/hero-drone';
import { ProductCard } from '@/components/store/product-card';
import { SectionHeading } from '@/components/store/section-heading';
import StoreLayout from '@/layouts/store-layout';
import { cn } from '@/lib/utils';
import type { Product } from '@/types';
import { Link } from '@inertiajs/react';
import { BadgeCheck, FileText, Headset, PackageCheck, ShieldCheck, Truck } from 'lucide-react';

interface Props {
    featured: Product[];
    drones: Product[];
    newArrivals: Product[];
    categories: { id: string; name: string; slug: string; icon: string | null; description: string | null; regulatory_class: string; products_count: number }[];
}

const FEATURES = [
    { icon: BadgeCheck, title: 'Verified Sourcing', body: 'NEMTEK-owned stock and authorized suppliers only.' },
    { icon: ShieldCheck, title: 'Compliance First', body: 'Regulated items reviewed before they can be sold.' },
    { icon: Truck, title: 'Tracked Delivery', body: 'Clear lead times and delivery status on every order.' },
    { icon: Headset, title: 'Warranty & Support', body: 'Warranty, returns and technical support handled by NEMTEK.' },
];

const STEPS = [
    ['Browse & Compare', 'Filter by specs, brand and availability.'],
    ['Request a Quote', 'Bulk or project orders get a tailored quotation.'],
    ['Verify & Pay', 'Secure checkout. Regulated items are verified first.'],
    ['Deploy & Support', 'Tracked delivery plus warranty support.'],
];

export default function Home({ featured, drones, newArrivals, categories }: Props) {
    const heroProduct = drones.find((d) => d.badge === 'Most Popular') ?? drones.find((d) => d.is_featured) ?? featured[0];
    const highlightIndex = Math.max(0, drones.findIndex((d) => d.badge === 'Most Popular'));

    return (
        <StoreLayout title="Security & Technology Store">
            {/* ---------------- Hero ---------------- */}
            <section className="relative overflow-hidden">
                <span className="ghost-text absolute top-2 right-[4%] hidden text-[22rem] lg:block" aria-hidden>
                    X7
                </span>
                <div className="relative mx-auto grid max-w-7xl grid-cols-1 items-center gap-8 px-4 pt-10 pb-16 sm:px-6 lg:grid-cols-[1fr_1.25fr] lg:pt-16">
                    <div>
                        <h1 className="font-display text-[3.4rem] leading-[0.92] font-bold uppercase sm:text-7xl lg:text-[5.5rem]">
                            Secure
                            <br />
                            <span className="text-brand">Your</span>
                            <br />
                            World
                        </h1>
                        <p className="text-ink/70 mt-6 max-w-sm text-[15px] leading-relaxed">
                            Professional security and technology — surveillance, drones, access control, networking and power. Sourced, verified and delivered by NEMTEK.
                        </p>
                        <div className="mt-8 flex flex-wrap items-center gap-5">
                            <ArrowButton href={route('categories.show', 'drones')}>Explore Drones</ArrowButton>
                            <Link href={route('rfq.create')} className="group inline-flex items-center gap-3 text-sm font-semibold">
                                <span className="border-ink flex size-9 items-center justify-center rounded-full border-2 transition group-hover:bg-ink group-hover:text-white">
                                    <FileText className="size-4" />
                                </span>
                                Request a Quote
                            </Link>
                        </div>
                    </div>

                    <div className="relative">
                        <HeroDrone className="w-full drop-shadow-2xl" />
                        {heroProduct && (
                            <Link
                                href={route('products.show', heroProduct.slug)}
                                className="absolute bottom-2 left-2 hidden items-center gap-3 rounded-2xl bg-white/90 py-2 pr-4 pl-2 text-xs shadow-lg backdrop-blur sm:flex"
                            >
                                <span className="bg-ink text-brand font-display rounded-xl px-2.5 py-2 text-sm font-bold">NEW</span>
                                <span>
                                    <span className="block font-semibold">{heroProduct.name}</span>
                                    <span className="text-muted-foreground">{heroProduct.short_description?.slice(0, 48)}…</span>
                                </span>
                            </Link>
                        )}
                        <div className="absolute top-1/2 -right-1 hidden -translate-y-1/2 flex-col gap-3 xl:flex">
                            {categories.slice(0, 4).map((c) => (
                                <Link key={c.slug} href={route('categories.show', c.slug)} title={c.name} className="bg-ink text-white hover:text-brand flex size-9 items-center justify-center rounded-full transition">
                                    <CategoryIcon icon={c.icon} className="size-4" />
                                </Link>
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            {/* ---------------- Dark feature panel ---------------- */}
            <section className="mx-auto max-w-7xl px-4 sm:px-6">
                <div className="bg-ink on-ink relative grid grid-cols-1 items-center gap-10 overflow-hidden rounded-3xl p-8 text-white sm:p-12 lg:grid-cols-2">
                    <div className="relative order-2 lg:order-1">
                        <div className="absolute inset-0 rounded-full bg-[radial-gradient(circle_at_50%_60%,rgba(124,194,31,0.18),transparent_60%)]" />
                        <HeroDrone className="relative w-full [filter:drop-shadow(0_30px_40px_rgba(0,0,0,0.6))_brightness(1.25)]" />
                    </div>
                    <div className="order-1 lg:order-2">
                        <p className="eyebrow">Precision in every detail</p>
                        <h2 className="font-display mt-3 text-4xl leading-none font-bold uppercase sm:text-5xl">
                            Engineered for
                            <br />
                            Security
                        </h2>
                        <div className="mt-10 grid gap-x-8 gap-y-8 sm:grid-cols-2">
                            {FEATURES.map(({ icon: Icon, title, body }, i) => (
                                <div key={title} className={cn('flex gap-4', i < 2 && 'sm:border-b sm:border-white/10 sm:pb-8')}>
                                    <Icon className="text-brand size-7 shrink-0" strokeWidth={1.5} />
                                    <div>
                                        <p className="text-[13px] font-semibold tracking-wide uppercase">{title}</p>
                                        <p className="mt-1 text-[13px] leading-relaxed text-white/60">{body}</p>
                                    </div>
                                </div>
                            ))}
                        </div>
                    </div>
                </div>
            </section>

            {/* ---------------- Top picks ---------------- */}
            {drones.length > 0 && (
                <section className="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
                    <SectionHeading eyebrow="Our top picks" title="Choose your perfect drone" subtitle="Enterprise-grade drones for inspection, mapping, security patrol and search & rescue." />
                    <div className="mt-10 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        {drones.map((p, i) => (
                            <ProductCard key={p.id} product={p} highlighted={i === highlightIndex} />
                        ))}
                    </div>
                    <div className="mt-8 flex justify-center">
                        <ArrowButton href={route('categories.show', 'drones')}>View All Drones</ArrowButton>
                    </div>
                </section>
            )}

            {/* ---------------- Categories ---------------- */}
            <section className="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
                <SectionHeading align="left" eyebrow="Shop by category" title="Everything security & tech" />
                <div className="mt-8 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-5">
                    {categories.map((c) => (
                        <Link key={c.slug} href={route('categories.show', c.slug)} className="group hover:bg-ink relative flex flex-col justify-between overflow-hidden rounded-2xl border border-black/[0.06] bg-white p-5 transition hover:text-white">
                            <span className="bg-canvas group-hover:bg-white/10 flex size-11 items-center justify-center rounded-xl transition">
                                <CategoryIcon icon={c.icon} className="text-ink group-hover:text-brand size-5" />
                            </span>
                            <span className="mt-8">
                                <span className="font-display block text-[15px] leading-tight font-semibold uppercase">{c.name}</span>
                                <span className="text-muted-foreground mt-1 block text-xs group-hover:text-white/60">
                                    {c.products_count} products{c.regulatory_class !== 'STANDARD' && ' · Regulated'}
                                </span>
                            </span>
                        </Link>
                    ))}
                </div>
            </section>

            {/* ---------------- Featured ---------------- */}
            <section className="mx-auto mt-24 max-w-7xl px-4 sm:px-6">
                <div className="flex flex-wrap items-end justify-between gap-4">
                    <SectionHeading align="left" eyebrow="Featured" title="Trusted by professionals" />
                    <Link href={route('shop', { sort: 'featured' })} className="text-sm font-semibold underline-offset-4 hover:underline">
                        Shop all products →
                    </Link>
                </div>
                <div className="mt-8 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    {featured.map((p) => (
                        <ProductCard key={p.id} product={p} />
                    ))}
                </div>
            </section>

            {/* ---------------- Steps ---------------- */}
            <section className="relative mx-auto mt-24 max-w-7xl px-4 sm:px-6">
                <div className="grid grid-cols-1 items-center gap-12 lg:grid-cols-2">
                    <div>
                        <p className="eyebrow">Get started</p>
                        <h2 className="font-display mt-2 text-4xl font-bold uppercase sm:text-5xl">Buy smart, buy safe.</h2>
                        <p className="text-muted-foreground mt-3 max-w-sm text-sm">From a single camera to a full site deployment — a clear path from browsing to installed and supported.</p>
                        <ol className="mt-8 space-y-5">
                            {STEPS.map(([title, body], i) => (
                                <li key={title} className="flex items-start gap-4">
                                    <span className={cn('flex size-10 shrink-0 items-center justify-center rounded-full text-sm font-bold', i === 0 ? 'bg-brand text-white' : 'bg-white text-ink border border-black/10')}>
                                        {String(i + 1).padStart(2, '0')}
                                    </span>
                                    <div>
                                        <p className="text-sm font-semibold tracking-wide uppercase">{title}</p>
                                        <p className="text-muted-foreground text-sm">{body}</p>
                                    </div>
                                </li>
                            ))}
                        </ol>
                    </div>
                    <div className="relative">
                        <span className="ghost-text absolute -top-6 right-0 text-right text-7xl sm:text-8xl" aria-hidden>
                            Ready
                            <br />
                            to ship
                        </span>
                        <div className="relative grid grid-cols-2 gap-3">
                            {newArrivals.map((p) => (
                                <Link key={p.id} href={route('products.show', p.slug)} className="rounded-2xl border border-black/[0.06] bg-white p-4 transition hover:shadow-lg">
                                    <p className="eyebrow !text-[10px]">New</p>
                                    <p className="font-display mt-2 line-clamp-2 text-sm font-semibold uppercase">{p.name}</p>
                                    <p className="text-muted-foreground mt-1 inline-flex items-center gap-1 text-xs">
                                        <PackageCheck className="text-brand-600 size-3.5" /> {p.availability_label}
                                    </p>
                                </Link>
                            ))}
                        </div>
                        <div className="bg-brand mt-6 ml-auto h-1 w-24 rounded-full" />
                    </div>
                </div>
            </section>
        </StoreLayout>
    );
}
