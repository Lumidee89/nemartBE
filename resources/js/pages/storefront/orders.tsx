import { ArrowButton } from '@/components/store/arrow-button';
import { OrderStatusPill } from '@/components/store/order-status';
import { Pagination } from '@/components/store/pagination';
import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import type { OrderSummary, Paginated } from '@/types';
import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';

export default function Orders({ orders }: { orders: Paginated<OrderSummary> }) {
    return (
        <StoreLayout title="My orders">
            <div className="mx-auto max-w-4xl px-4 pt-10 sm:px-6">
                <p className="eyebrow">Account</p>
                <h1 className="font-display mt-1 text-5xl font-bold uppercase">My orders</h1>

                {orders.data.length === 0 ? (
                    <div className="mt-10 rounded-3xl bg-white p-12 text-center">
                        <p className="font-display text-2xl font-bold uppercase">No orders yet</p>
                        <ArrowButton href={route('shop')} className="mt-6">
                            Start shopping
                        </ArrowButton>
                    </div>
                ) : (
                    <ul className="mt-8 space-y-3">
                        {orders.data.map((o) => (
                            <li key={o.id}>
                                <Link href={route('orders.show', o.id)} className="flex items-center gap-4 rounded-2xl bg-white p-5 transition hover:shadow-md">
                                    <div className="min-w-0 flex-1">
                                        <p className="font-semibold">{o.reference}</p>
                                        <p className="text-muted-foreground text-xs">
                                            {new Date(o.placed_at).toLocaleDateString('en-NG', { dateStyle: 'medium' })} · {o.item_count} item(s)
                                        </p>
                                    </div>
                                    <div className="hidden flex-col items-end gap-1 sm:flex">
                                        <OrderStatusPill status={o.status} label={o.status_label} />
                                        <OrderStatusPill status={o.payment_status} label={`Payment: ${o.payment_status_label}`} />
                                    </div>
                                    <p className="font-bold">{formatMoney(o.total, o.currency)}</p>
                                    <ChevronRight className="size-4 text-neutral-400" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
                <Pagination links={orders.meta?.links} />
            </div>
        </StoreLayout>
    );
}
