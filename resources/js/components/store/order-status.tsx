import { cn } from '@/lib/utils';

const TONE: Record<string, string> = {
    PENDING_PAYMENT: 'bg-amber-50 text-amber-700',
    PAYMENT_CONFIRMED: 'bg-sky-50 text-sky-700',
    PROCESSING: 'bg-sky-50 text-sky-700',
    PROCUREMENT_PENDING: 'bg-sky-50 text-sky-700',
    READY_FOR_DISPATCH: 'bg-sky-50 text-sky-700',
    SHIPPED: 'bg-brand-50 text-brand-600',
    DELIVERED: 'bg-brand-50 text-brand-600',
    CANCELLED: 'bg-neutral-100 text-neutral-500',
    REFUNDED: 'bg-neutral-100 text-neutral-500',
    PENDING: 'bg-amber-50 text-amber-700',
    SUCCESS: 'bg-brand-50 text-brand-600',
    FAILED: 'bg-red-50 text-red-600',
    ABANDONED: 'bg-neutral-100 text-neutral-500',
    PARTIALLY_REFUNDED: 'bg-neutral-100 text-neutral-600',
};

export function OrderStatusPill({ status, label, className }: { status: string; label: string; className?: string }) {
    return <span className={cn('inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium whitespace-nowrap', TONE[status] ?? 'bg-neutral-100 text-neutral-600', className)}>{label}</span>;
}
