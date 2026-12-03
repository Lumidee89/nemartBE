import { CategoryIcon } from '@/components/store/category-icon';
import { FlashToast } from '@/components/store/flash-toast';
import { Wordmark } from '@/components/store/wordmark';
import { useCompare } from '@/hooks/use-compare';
import { cn } from '@/lib/utils';
import type { SharedData } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { Bell, ChevronDown, GitCompareArrows, LayoutDashboard, Menu, Search, ShoppingBag, User, X } from 'lucide-react';
import { FormEvent, useState } from 'react';

export default function StoreLayout({ children, title }: { children: React.ReactNode; title?: string }) {
    const { auth, cartCount, navCategories, unreadNotifications } = usePage<SharedData>().props;
    const compare = useCompare();
    const [menuOpen, setMenuOpen] = useState(false);
    const [catOpen, setCatOpen] = useState(false);
    const [q, setQ] = useState(() => (typeof window !== 'undefined' ? (new URLSearchParams(window.location.search).get('q') ?? '') : ''));

    const submitSearch = (e: FormEvent) => {
        e.preventDefault();
        router.get(route('shop'), q ? { q } : {});
        setMenuOpen(false);
    };

    return (
        <div className="storefront bg-canvas text-ink min-h-screen overflow-x-clip">
            {title && <Head title={title} />}

            <header className="bg-canvas/85 sticky top-0 z-40 border-b border-black/[0.06] backdrop-blur-md">
                <div className="mx-auto flex h-16 max-w-7xl items-center gap-4 px-4 sm:px-6">
                    <button className="-ml-1 rounded-full p-2 lg:hidden" onClick={() => setMenuOpen(true)} aria-label="Open menu">
                        <Menu className="size-5" />
                    </button>

                    <Link href={route('home')} aria-label="NEMART home">
                        <Wordmark />
                    </Link>

                    <nav className="ml-6 hidden items-center gap-1 text-sm font-medium lg:flex">
                        <div className="relative" onMouseEnter={() => setCatOpen(true)} onMouseLeave={() => setCatOpen(false)}>
                            <button className="inline-flex items-center gap-1 rounded-full px-3 py-2 hover:bg-black/5" aria-expanded={catOpen} onClick={() => setCatOpen((v) => !v)}>
                                Categories <ChevronDown className="size-3.5" />
                            </button>
                            {catOpen && (
                                <div className="absolute top-full left-0 pt-2">
                                    <div className="grid w-[720px] grid-cols-2 gap-1 rounded-2xl border border-black/5 bg-white p-3 shadow-2xl">
                                        {navCategories.map((c) => (
                                            <Link key={c.slug} href={route('categories.show', c.slug)} className="group flex items-start gap-3 rounded-xl p-3 hover:bg-neutral-50">
                                                <span className="bg-ink text-brand flex size-9 shrink-0 items-center justify-center rounded-lg">
                                                    <CategoryIcon icon={c.icon} className="size-4" />
                                                </span>
                                                <span>
                                                    <span className="block text-sm font-semibold">{c.name}</span>
                                                    <span className="text-muted-foreground line-clamp-1 text-xs">{c.children.slice(0, 3).map((s) => s.name).join(' · ')}</span>
                                                </span>
                                            </Link>
                                        ))}
                                    </div>
                                </div>
                            )}
                        </div>
                        <NavLink href={route('shop')}>Shop All</NavLink>
                        <NavLink href={route('categories.show', 'drones')}>Drones</NavLink>
                        <NavLink href={route('categories.show', 'cctv')}>CCTV</NavLink>
                        <NavLink href={route('rfq.create')}>Request a Quote</NavLink>
                    </nav>

                    <form onSubmit={submitSearch} className="ml-auto hidden max-w-xs flex-1 md:block">
                        <label className="relative block">
                            <span className="sr-only">Search products</span>
                            <Search className="absolute top-1/2 left-3.5 size-4 -translate-y-1/2 text-neutral-400" />
                            <input
                                value={q}
                                onChange={(e) => setQ(e.target.value)}
                                placeholder="Search cameras, drones, models…"
                                className="focus:ring-brand/40 h-10 w-full rounded-full border border-black/[0.08] bg-white pr-4 pl-10 text-sm outline-none focus:ring-2"
                            />
                        </label>
                    </form>

                    <div className="ml-auto flex items-center gap-1 md:ml-2">
                        {compare.ids.length > 0 && (
                            <Link href={route('compare', { ids: compare.ids })} className="relative rounded-full p-2.5 hover:bg-black/5" aria-label="Compare products">
                                <GitCompareArrows className="size-5" />
                                <Badge>{compare.ids.length}</Badge>
                            </Link>
                        )}
                        <Link href={route('cart.show')} className="relative rounded-full p-2.5 hover:bg-black/5" aria-label={`Cart, ${cartCount} items`}>
                            <ShoppingBag className="size-5" />
                            {cartCount > 0 && <Badge>{cartCount}</Badge>}
                        </Link>
                        {auth.user ? (
                            <>
                                <Link href={route('notifications.index')} className="relative rounded-full p-2.5 hover:bg-black/5" aria-label={`Notifications, ${unreadNotifications} unread`}>
                                    <Bell className="size-5" />
                                    {unreadNotifications > 0 && <Badge>{unreadNotifications}</Badge>}
                                </Link>
                                {auth.user.is_staff && (
                                    <Link href={route('admin.dashboard')} className="hidden rounded-full p-2.5 hover:bg-black/5 sm:block" aria-label="Admin console">
                                        <LayoutDashboard className="size-5" />
                                    </Link>
                                )}
                                <Link href={route('dashboard')} className="bg-ink ml-1 flex size-9 items-center justify-center rounded-full text-sm font-semibold text-white" aria-label="My account">
                                    {auth.user.name.charAt(0).toUpperCase()}
                                </Link>
                            </>
                        ) : (
                            <Link href={route('login')} className="bg-ink ml-1 inline-flex items-center gap-2 rounded-full px-4 py-2 text-sm font-semibold text-white">
                                <User className="size-4" /> <span className="hidden sm:inline">Sign in</span>
                            </Link>
                        )}
                    </div>
                </div>
            </header>

            {/* Mobile drawer */}
            {menuOpen && (
                <div className="fixed inset-0 z-50 lg:hidden">
                    <div className="absolute inset-0 bg-black/40" onClick={() => setMenuOpen(false)} />
                    <div className="absolute inset-y-0 left-0 flex w-[86%] max-w-sm flex-col overflow-y-auto bg-white p-5">
                        <div className="flex items-center justify-between">
                            <Wordmark />
                            <button onClick={() => setMenuOpen(false)} aria-label="Close menu" className="rounded-full p-2 hover:bg-neutral-100">
                                <X className="size-5" />
                            </button>
                        </div>
                        <form onSubmit={submitSearch} className="mt-5">
                            <input value={q} onChange={(e) => setQ(e.target.value)} placeholder="Search products" className="h-11 w-full rounded-full border px-4 text-sm" />
                        </form>
                        <div className="mt-6 space-y-1">
                            <Link href={route('shop')} className="block rounded-xl px-3 py-2.5 font-semibold hover:bg-neutral-50">Shop All</Link>
                            <Link href={route('rfq.create')} className="block rounded-xl px-3 py-2.5 font-semibold hover:bg-neutral-50">Request a Quote</Link>
                            {auth.user && (
                                <>
                                    <Link href={route('orders.index')} className="block rounded-xl px-3 py-2.5 font-semibold hover:bg-neutral-50">My Orders</Link>
                                    <Link href={route('support.index')} className="block rounded-xl px-3 py-2.5 font-semibold hover:bg-neutral-50">Support & Returns</Link>
                                </>
                            )}
                        </div>
                        <p className="eyebrow mt-6 px-3">Categories</p>
                        <div className="mt-2 space-y-0.5">
                            {navCategories.map((c) => (
                                <Link key={c.slug} href={route('categories.show', c.slug)} className="flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm hover:bg-neutral-50">
                                    <CategoryIcon icon={c.icon} className="text-brand-600 size-4" /> {c.name}
                                </Link>
                            ))}
                        </div>
                    </div>
                </div>
            )}

            <main>{children}</main>

            <footer className="bg-ink mt-24 text-white">
                <div className="mx-auto grid max-w-7xl gap-10 px-4 py-14 sm:px-6 md:grid-cols-4">
                    <div className="md:col-span-1">
                        <Wordmark inverted />
                        <p className="mt-4 text-sm text-white/60">Security and technology products, centrally sourced and verified by NEMTEK SOLUTIONS LTD.</p>
                    </div>
                    <FooterCol title="Shop" links={navCategories.slice(0, 5).map((c) => [c.name, route('categories.show', c.slug)])} />
                    <FooterCol title="More" links={navCategories.slice(5).map((c) => [c.name, route('categories.show', c.slug)])} />
                    <FooterCol
                        title="Business"
                        links={[
                            ['Request for Quotation', route('rfq.create')],
                            ['My Account', route('dashboard')],
                            ['Support, Warranty & Returns', route('support.index')],
                            ['Compare Products', route('compare')],
                            ['Privacy Policy', route('privacy')],
                            ['Delete your account', route('account-deletion')],
                        ]}
                    />
                </div>
                <div className="border-t border-white/10">
                    <p className="mx-auto max-w-7xl px-4 py-5 text-xs text-white/50 sm:px-6">
                        © {new Date().getFullYear()} NEMTEK SOLUTIONS LTD. Regulated items are sold only after compliance verification and applicable licensing.
                    </p>
                </div>
            </footer>

            <FlashToast />
        </div>
    );
}

function NavLink({ href, children }: { href: string; children: React.ReactNode }) {
    const { url } = usePage();
    const active = typeof window !== 'undefined' && href.endsWith(url);
    return (
        <Link href={href} className={cn('rounded-full px-3 py-2 hover:bg-black/5', active && 'bg-black/5')}>
            {children}
        </Link>
    );
}

function Badge({ children }: { children: React.ReactNode }) {
    return <span className="bg-brand text-ink absolute top-1 right-1 flex min-w-4 items-center justify-center rounded-full px-1 text-[10px] leading-4 font-bold">{children}</span>;
}

function FooterCol({ title, links }: { title: string; links: [string, string][] }) {
    return (
        <div>
            <p className="font-display text-sm font-semibold tracking-wider uppercase">{title}</p>
            <ul className="mt-4 space-y-2 text-sm text-white/60">
                {links.map(([label, href]) => (
                    <li key={href}>
                        <Link href={href} className="hover:text-brand">
                            {label}
                        </Link>
                    </li>
                ))}
            </ul>
        </div>
    );
}
