import { ArrowButton } from '@/components/store/arrow-button';
import { ProductVisual } from '@/components/store/product-visual';
import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import type { CartSummary, SharedData } from '@/types';
import { Link, router, usePage } from '@inertiajs/react';
import { AlertTriangle, Lock, Minus, Plus, Trash2 } from 'lucide-react';

export default function Cart({ cart }: { cart: CartSummary }) {
    const { auth } = usePage<SharedData>().props;
    const setQty = (id: string, quantity: number) => router.patch(route('cart.items.update', id), { quantity }, { preserveScroll: true });
    const remove = (id: string) => router.delete(route('cart.items.destroy', id), { preserveScroll: true });

    return (
        <StoreLayout title="Cart">
            <div className="mx-auto max-w-6xl px-4 pt-10 sm:px-6">
                <p className="eyebrow">{cart.item_count} items</p>
                <h1 className="font-display mt-1 text-5xl font-bold uppercase">Your cart</h1>

                {cart.items.length === 0 ? (
                    <div className="mt-10 rounded-3xl bg-white p-12 text-center">
                        <p className="font-display text-2xl font-bold uppercase">Your cart is empty</p>
                        <p className="text-muted-foreground mt-2 text-sm">Browse the catalogue to find cameras, drones, networking and more.</p>
                        <ArrowButton href={route('shop')} className="mt-6">
                            Start shopping
                        </ArrowButton>
                    </div>
                ) : (
                    <div className="mt-8 grid gap-8 lg:grid-cols-[1fr_360px]">
                        <ul className="space-y-3">
                            {cart.items.map((line) => (
                                <li key={line.id} className="flex gap-4 rounded-2xl bg-white p-4">
                                    <Link href={route('products.show', line.product.slug)} className="bg-canvas size-24 shrink-0 rounded-xl p-2">
                                        <ProductVisual src={line.product.image} alt={line.product.name} categorySlug={line.product.category?.slug} size="sm" />
                                    </Link>
                                    <div className="flex flex-1 flex-col">
                                        <div className="flex items-start justify-between gap-3">
                                            <div>
                                                <p className="text-muted-foreground text-xs">{line.product.brand}</p>
                                                <Link href={route('products.show', line.product.slug)} className="font-display font-semibold uppercase hover:underline">
                                                    {line.product.name}
                                                </Link>
                                                <p className="text-muted-foreground text-xs">SKU {line.product.sku}</p>
                                            </div>
                                            <p className="font-bold whitespace-nowrap">{formatMoney(line.line_total, cart.currency)}</p>
                                        </div>
                                        {line.issues.length > 0 && (
                                            <p className="mt-2 inline-flex items-center gap-1.5 text-xs text-red-600">
                                                <AlertTriangle className="size-3.5" /> {line.issues[0]}
                                            </p>
                                        )}
                                        <div className="mt-auto flex items-center justify-between pt-3">
                                            <div className="flex h-9 items-center rounded-full border">
                                                <button className="px-3 disabled:opacity-30" disabled={line.quantity <= 1} onClick={() => setQty(line.id, line.quantity - 1)} aria-label="Decrease">
                                                    <Minus className="size-3.5" />
                                                </button>
                                                <span className="w-7 text-center text-sm font-semibold tabular-nums">{line.quantity}</span>
                                                <button
                                                    className="px-3 disabled:opacity-30"
                                                    disabled={line.quantity >= line.product.max_quantity}
                                                    onClick={() => setQty(line.id, line.quantity + 1)}
                                                    aria-label="Increase"
                                                >
                                                    <Plus className="size-3.5" />
                                                </button>
                                            </div>
                                            <button onClick={() => remove(line.id)} className="inline-flex items-center gap-1 text-xs text-neutral-500 hover:text-red-600">
                                                <Trash2 className="size-3.5" /> Remove
                                            </button>
                                        </div>
                                    </div>
                                </li>
                            ))}
                        </ul>

                        <aside className="bg-ink h-fit rounded-3xl p-6 text-white lg:sticky lg:top-24">
                            <p className="font-display text-xl font-bold uppercase">Order summary</p>
                            <dl className="mt-6 space-y-3 text-sm">
                                <div className="flex justify-between">
                                    <dt className="text-white/60">Subtotal</dt>
                                    <dd className="font-semibold">{formatMoney(cart.subtotal, cart.currency)}</dd>
                                </div>
                                <div className="flex justify-between">
                                    <dt className="text-white/60">Delivery</dt>
                                    <dd className="text-white/60">Shown at checkout</dd>
                                </div>
                            </dl>
                            <div className="mt-6 flex justify-between border-t border-white/10 pt-4">
                                <span>Total</span>
                                <span className="text-brand text-2xl font-bold">{formatMoney(cart.subtotal, cart.currency)}</span>
                            </div>
                            {cart.can_checkout ? (
                                <Link
                                    href={route('checkout.show')}
                                    className="bg-brand text-ink mt-6 inline-flex h-12 w-full items-center justify-center gap-2 rounded-full font-semibold"
                                >
                                    <Lock className="size-4" /> {auth.user ? 'Proceed to checkout' : 'Sign in to checkout'}
                                </Link>
                            ) : (
                                <button disabled className="bg-brand text-ink mt-6 inline-flex h-12 w-full items-center justify-center gap-2 rounded-full font-semibold opacity-50">
                                    <Lock className="size-4" /> Proceed to checkout
                                </button>
                            )}
                            {!cart.can_checkout && <p className="mt-3 text-xs text-red-300">Resolve the highlighted items before checking out.</p>}
                            <Link href={route('rfq.create')} className="mt-4 block text-center text-xs text-white/60 underline-offset-4 hover:underline">
                                Need volume pricing? Request a quotation
                            </Link>
                        </aside>
                    </div>
                )}
            </div>
        </StoreLayout>
    );
}
