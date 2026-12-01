import { formatMoney } from '@/lib/format';
import { Head, router } from '@inertiajs/react';
import { FlaskConical } from 'lucide-react';

interface Props {
    payment: { reference: string; amount: string; currency: string };
    order: { reference: string; contact_email: string };
    actionUrl: string;
}

/** Development-only stand-in for a hosted payment page. */
export default function FakePay({ payment, order, actionUrl }: Props) {
    const submit = (outcome: 'success' | 'failed') => router.post(actionUrl, { outcome });

    return (
        <div className="storefront bg-canvas flex min-h-screen items-center justify-center p-4">
            <Head title="Test payment" />
            <div className="w-full max-w-sm rounded-3xl bg-white p-8 text-center shadow-xl">
                <span className="inline-flex items-center gap-1.5 rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                    <FlaskConical className="size-3.5" /> TEST MODE — no money moves
                </span>
                <p className="text-muted-foreground mt-6 text-sm">Order {order.reference}</p>
                <p className="mt-1 text-4xl font-bold">{formatMoney(payment.amount, payment.currency)}</p>
                <p className="text-muted-foreground mt-1 text-xs">{order.contact_email}</p>
                <button onClick={() => submit('success')} className="bg-ink mt-8 h-12 w-full rounded-full font-semibold text-white">
                    Simulate successful payment
                </button>
                <button onClick={() => submit('failed')} className="mt-3 h-12 w-full rounded-full border font-semibold">
                    Simulate declined payment
                </button>
                <p className="text-muted-foreground mt-6 text-[11px]">Set PAYMENT_GATEWAY=paystack or flutterwave in .env to use a real provider.</p>
            </div>
        </div>
    );
}
