import InputError from '@/components/input-error';
import { ProductVisual } from '@/components/store/product-visual';
import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import { useIdempotencyKey } from '@/lib/idempotency';
import { cn } from '@/lib/utils';
import type { Address, CartSummary } from '@/types';
import { Link, router, useForm } from '@inertiajs/react';
import { AlertTriangle, Lock, MapPin, Plus, ShieldCheck, Timer } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface Props {
    cart: CartSummary;
    quote: { subtotal: string; discount: string; delivery_fee: string; total: string; promotion: { code: string; name: string } | null };
    promoCode: string | null;
    promoError: string | null;
    addresses: Address[];
    reservationMinutes: number;
    gateway: string;
}

const EMPTY = { label: '', recipient_name: '', phone: '', line1: '', line2: '', city: '', state: '' };

export default function Checkout({ cart, quote, addresses, reservationMinutes, gateway, promoCode, promoError }: Props) {
    const [code, setCode] = useState(promoCode ?? '');
    const [mode, setMode] = useState<'saved' | 'new'>(addresses.length ? 'saved' : 'new');
    const form = useForm({
        address_id: addresses.find((a) => a.is_default)?.id ?? addresses[0]?.id ?? '',
        address: { ...EMPTY },
        notes: '',
    });
    const errors = form.errors as Record<string, string>;
    const blocked = !cart.can_checkout;
    const idem = useIdempotencyKey();

    const submit = (e: FormEvent) => {
        e.preventDefault();
        const promo_code = quote.promotion?.code ?? null;
        const idempotency_key = idem.key;
        form.transform((data) =>
            mode === 'saved'
                ? { address_id: data.address_id, notes: data.notes, promo_code, idempotency_key }
                : { address: data.address, notes: data.notes, promo_code, idempotency_key },
        );
        // A dropped connection keeps the key, so pressing again can't place a second order.
        form.post(route('checkout.store'), { onSuccess: idem.renew, onError: idem.renew });
    };

    const setAddr = (key: keyof typeof EMPTY, value: string) => form.setData('address', { ...form.data.address, [key]: value });

    return (
        <StoreLayout title="Checkout">
            <form onSubmit={submit} className="mx-auto grid max-w-6xl gap-8 px-4 pt-10 sm:px-6 lg:grid-cols-[1fr_380px]">
                <div className="space-y-6">
                    <div>
                        <p className="eyebrow">Secure checkout</p>
                        <h1 className="font-display mt-1 text-5xl font-bold uppercase">Checkout</h1>
                    </div>

                    <section className="rounded-3xl bg-white p-6">
                        <div className="flex items-center justify-between">
                            <h2 className="font-display flex items-center gap-2 text-xl font-bold uppercase">
                                <MapPin className="text-brand-600 size-5" /> Delivery address
                            </h2>
                            {addresses.length > 0 && (
                                <button
                                    type="button"
                                    onClick={() => setMode(mode === 'saved' ? 'new' : 'saved')}
                                    className="inline-flex items-center gap-1 text-sm font-semibold"
                                >
                                    {mode === 'saved' ? (
                                        <>
                                            <Plus className="size-4" /> New address
                                        </>
                                    ) : (
                                        'Use a saved address'
                                    )}
                                </button>
                            )}
                        </div>

                        {mode === 'saved' ? (
                            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                {addresses.map((a) => (
                                    <label
                                        key={a.id}
                                        className={cn(
                                            'cursor-pointer rounded-2xl border-2 p-4 text-sm transition',
                                            form.data.address_id === a.id ? 'border-ink' : 'bg-canvas border-transparent',
                                        )}
                                    >
                                        <input
                                            type="radio"
                                            name="address"
                                            className="sr-only"
                                            checked={form.data.address_id === a.id}
                                            onChange={() => form.setData('address_id', a.id)}
                                        />
                                        <span className="font-semibold">
                                            {a.label ?? 'Address'} {a.is_default && <span className="text-brand-600 text-xs">· Default</span>}
                                        </span>
                                        <span className="text-muted-foreground mt-1 block">
                                            {a.recipient_name} · {a.phone}
                                            <br />
                                            {a.line1}
                                            {a.line2 && `, ${a.line2}`}, {a.city}, {a.state}
                                        </span>
                                    </label>
                                ))}
                            </div>
                        ) : (
                            <div className="mt-4 grid gap-3 sm:grid-cols-2">
                                <Field label="Recipient name" error={errors['address.recipient_name']}>
                                    <input
                                        className="input"
                                        required
                                        value={form.data.address.recipient_name}
                                        onChange={(e) => setAddr('recipient_name', e.target.value)}
                                    />
                                </Field>
                                <Field label="Phone" error={errors['address.phone']}>
                                    <input
                                        className="input"
                                        required
                                        type="tel"
                                        value={form.data.address.phone}
                                        onChange={(e) => setAddr('phone', e.target.value)}
                                    />
                                </Field>
                                <Field label="Address line 1" error={errors['address.line1']} className="sm:col-span-2">
                                    <input
                                        className="input"
                                        required
                                        value={form.data.address.line1}
                                        onChange={(e) => setAddr('line1', e.target.value)}
                                    />
                                </Field>
                                <Field label="Address line 2 (optional)" className="sm:col-span-2">
                                    <input className="input" value={form.data.address.line2} onChange={(e) => setAddr('line2', e.target.value)} />
                                </Field>
                                <Field label="City" error={errors['address.city']}>
                                    <input
                                        className="input"
                                        required
                                        value={form.data.address.city}
                                        onChange={(e) => setAddr('city', e.target.value)}
                                    />
                                </Field>
                                <Field label="State" error={errors['address.state']}>
                                    <input
                                        className="input"
                                        required
                                        value={form.data.address.state}
                                        onChange={(e) => setAddr('state', e.target.value)}
                                    />
                                </Field>
                                <Field label="Label (optional)">
                                    <input
                                        className="input"
                                        placeholder="Office, Site A…"
                                        value={form.data.address.label}
                                        onChange={(e) => setAddr('label', e.target.value)}
                                    />
                                </Field>
                            </div>
                        )}
                        <InputError className="mt-2" message={errors.address_id} />
                    </section>

                    <section className="rounded-3xl bg-white p-6">
                        <h2 className="font-display text-xl font-bold uppercase">Order notes</h2>
                        <textarea
                            rows={3}
                            className="input mt-3 h-auto py-2"
                            placeholder="Delivery instructions, site contact, installation needs…"
                            value={form.data.notes}
                            onChange={(e) => form.setData('notes', e.target.value)}
                        />
                    </section>

                    <div className="flex items-start gap-3 rounded-2xl bg-white/60 p-4 text-xs text-neutral-600">
                        <Timer className="text-brand-600 size-4 shrink-0" />
                        <p>
                            In-stock items are held for you for <strong>{reservationMinutes} minutes</strong> while you pay. Regulated items may
                            require an End-User Certificate or licence before dispatch — our compliance team will contact you if needed.
                        </p>
                    </div>
                </div>

                <aside className="bg-ink h-fit rounded-3xl p-6 text-white lg:sticky lg:top-24">
                    <p className="font-display text-xl font-bold uppercase">Your order</p>
                    <ul className="mt-5 space-y-3">
                        {cart.items.map((line) => (
                            <li key={line.id} className="flex items-center gap-3 text-sm">
                                <span className="size-12 shrink-0 rounded-lg bg-white p-1">
                                    <ProductVisual
                                        src={line.product.image}
                                        alt={line.product.name}
                                        categorySlug={line.product.category?.slug}
                                        size="sm"
                                    />
                                </span>
                                <span className="min-w-0 flex-1">
                                    <span className="line-clamp-1">{line.product.name}</span>
                                    <span className="text-white/50">× {line.quantity}</span>
                                    {line.issues[0] && (
                                        <span className="flex items-center gap-1 text-xs text-red-300">
                                            <AlertTriangle className="size-3" /> {line.issues[0]}
                                        </span>
                                    )}
                                </span>
                                <span className="font-medium whitespace-nowrap">{formatMoney(line.line_total, cart.currency)}</span>
                            </li>
                        ))}
                    </ul>
                    <dl className="mt-6 space-y-2 border-t border-white/10 pt-4 text-sm">
                        <Row label="Subtotal" value={formatMoney(quote.subtotal, cart.currency)} />
                        {Number(quote.discount) > 0 && (
                            <Row label={`Discount (${quote.promotion?.code})`} value={`− ${formatMoney(quote.discount, cart.currency)}`} />
                        )}
                        <Row label="Delivery" value={Number(quote.delivery_fee) === 0 ? 'Free' : formatMoney(quote.delivery_fee, cart.currency)} />
                    </dl>
                    <div className="mt-4 flex gap-2">
                        <input
                            value={code}
                            onChange={(e) => setCode(e.target.value.toUpperCase())}
                            placeholder="Promo code"
                            aria-label="Promo code"
                            className="h-10 min-w-0 flex-1 rounded-full border border-white/15 bg-white/5 px-4 text-sm uppercase placeholder:text-white/40 placeholder:normal-case"
                        />
                        <button
                            type="button"
                            onClick={() => router.get(route('checkout.show'), code ? { code } : {}, { preserveState: true, preserveScroll: true })}
                            className="rounded-full border border-white/20 px-4 text-sm"
                        >
                            Apply
                        </button>
                    </div>
                    {promoError && <p className="mt-2 text-xs text-red-300">{promoError}</p>}
                    {quote.promotion && <p className="text-brand mt-2 text-xs">{quote.promotion.name} applied.</p>}
                    <div className="mt-4 flex items-end justify-between border-t border-white/10 pt-4">
                        <span>Total</span>
                        <span className="text-brand text-2xl font-bold">{formatMoney(quote.total, cart.currency)}</span>
                    </div>
                    <button
                        disabled={blocked || form.processing}
                        className="bg-brand text-ink mt-6 inline-flex h-12 w-full items-center justify-center gap-2 rounded-full font-semibold disabled:cursor-not-allowed disabled:opacity-50"
                    >
                        <Lock className="size-4" /> {form.processing ? 'Placing order…' : 'Place order & pay'}
                    </button>
                    {blocked && (
                        <p className="mt-3 text-xs text-red-300">
                            Some items can't be bought right now.{' '}
                            <Link href={route('cart.show')} className="underline">
                                Review your cart
                            </Link>
                            .
                        </p>
                    )}
                    <p className="mt-4 flex items-center justify-center gap-1.5 text-[11px] text-white/50">
                        <ShieldCheck className="size-3.5" /> Payment is processed by{' '}
                        {gateway === 'fake' ? 'a test gateway (development)' : gateway[0].toUpperCase() + gateway.slice(1)}. We never store card
                        details.
                    </p>
                </aside>
            </form>
        </StoreLayout>
    );
}

function Row({ label, value }: { label: string; value: string }) {
    return (
        <div className="flex justify-between">
            <dt className="text-white/60">{label}</dt>
            <dd>{value}</dd>
        </div>
    );
}

function Field({ label, error, className, children }: { label: string; error?: string; className?: string; children: React.ReactNode }) {
    return (
        <label className={cn('block', className)}>
            <span className="mb-1.5 block text-xs font-medium text-neutral-600">{label}</span>
            {children}
            <InputError message={error} className="mt-1" />
        </label>
    );
}
