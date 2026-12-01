import StoreLayout from '@/layouts/store-layout';
import { Link } from '@inertiajs/react';
import { CheckCircle2, Clock, XCircle } from 'lucide-react';

export default function PaymentResult({ status, message, reference }: { status: string; message: string; reference: string }) {
    const Icon = status === 'SUCCESS' ? CheckCircle2 : status === 'PENDING' ? Clock : XCircle;
    return (
        <StoreLayout title="Payment status">
            <div className="mx-auto max-w-lg px-4 pt-16 text-center sm:px-6">
                <div className="rounded-3xl bg-white p-10">
                    <Icon className={`mx-auto size-14 ${status === 'SUCCESS' ? 'text-brand' : status === 'PENDING' ? 'text-amber-500' : 'text-red-500'}`} />
                    <h1 className="font-display mt-4 text-3xl font-bold uppercase">Order {reference}</h1>
                    <p className="text-muted-foreground mt-2">{message}</p>
                    <p className="text-muted-foreground mt-6 text-sm">You can return to the NEMART app — your order status updates automatically.</p>
                    <Link href={route('login')} className="bg-ink mt-6 inline-block rounded-full px-6 py-3 text-sm font-semibold text-white">
                        Sign in to view order
                    </Link>
                </div>
            </div>
        </StoreLayout>
    );
}
