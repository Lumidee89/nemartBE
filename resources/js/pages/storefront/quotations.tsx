import { OrderStatusPill } from '@/components/store/order-status';
import StoreLayout from '@/layouts/store-layout';
import { formatMoney } from '@/lib/format';
import { Link } from '@inertiajs/react';
import { ChevronRight } from 'lucide-react';

export interface Quote {
    id: string;
    reference: string;
    rfq_reference: string | null;
    status: string;
    status_label: string;
    currency: string;
    subtotal: string;
    delivery_fee: string;
    total: string;
    valid_until: string | null;
    is_expired: boolean;
    can_accept: boolean;
    notes: string | null;
    terms: string | null;
    order_id: string | null;
    items?: { description: string; quantity: number; unit_price: string; line_total: string; lead_time_days: number | null }[];
}

const tone = (s: string) => (s === 'SENT' ? 'PENDING' : s === 'ACCEPTED' ? 'SUCCESS' : 'CANCELLED');

export default function Quotations({ quotations }: { quotations: Quote[] }) {
    return (
        <StoreLayout title="My quotations">
            <div className="mx-auto max-w-4xl px-4 pt-10 sm:px-6">
                <p className="eyebrow">Bulk & project orders</p>
                <h1 className="font-display mt-1 text-5xl font-bold uppercase">Quotations</h1>
                {quotations.length === 0 ? (
                    <div className="mt-8 rounded-3xl bg-white p-12 text-center">
                        <p className="text-muted-foreground text-sm">No quotations yet. Submit an RFQ and our team will send you one.</p>
                        <Link href={route('rfq.create')} className="bg-ink mt-5 inline-block rounded-full px-5 py-2.5 text-sm font-semibold text-white">
                            Request a quote
                        </Link>
                    </div>
                ) : (
                    <ul className="mt-8 space-y-3">
                        {quotations.map((q) => (
                            <li key={q.id}>
                                <Link href={route('quotations.show', q.id)} className="flex items-center gap-4 rounded-2xl bg-white p-5 hover:shadow-md">
                                    <div className="flex-1">
                                        <p className="font-semibold">{q.reference}</p>
                                        <p className="text-muted-foreground text-xs">
                                            For RFQ {q.rfq_reference}
                                            {q.valid_until && ` · valid until ${q.valid_until}`}
                                        </p>
                                    </div>
                                    <OrderStatusPill status={tone(q.is_expired && q.status === 'SENT' ? 'EXPIRED' : q.status)} label={q.is_expired && q.status === 'SENT' ? 'Expired' : q.status_label} />
                                    <p className="font-bold">{formatMoney(q.total, q.currency)}</p>
                                    <ChevronRight className="size-4 text-neutral-400" />
                                </Link>
                            </li>
                        ))}
                    </ul>
                )}
            </div>
        </StoreLayout>
    );
}
