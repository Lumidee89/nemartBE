import { cn } from '@/lib/utils';
import type { Availability } from '@/types';

const STYLES: Record<Availability, string> = {
    IN_STOCK: 'bg-brand-50 text-brand-600 ring-brand/30',
    LOW_STOCK: 'bg-amber-50 text-amber-700 ring-amber-300/50',
    AVAILABLE_ON_ORDER: 'bg-sky-50 text-sky-700 ring-sky-300/50',
    OUT_OF_STOCK: 'bg-neutral-100 text-neutral-500 ring-neutral-300/60',
    UNVERIFIED: 'bg-neutral-100 text-neutral-500 ring-neutral-300/60',
    DISCONTINUED: 'bg-red-50 text-red-600 ring-red-300/50',
};

export function AvailabilityBadge({ status, label, leadTime, className }: { status: Availability; label: string; leadTime?: number | null; className?: string }) {
    return (
        <span className={cn('inline-flex items-center gap-1.5 rounded-full px-2.5 py-0.5 text-[11px] font-medium ring-1', STYLES[status], className)}>
            <span className="size-1.5 rounded-full bg-current" />
            {label}
            {status === 'AVAILABLE_ON_ORDER' && leadTime ? ` · ${leadTime} days` : ''}
        </span>
    );
}
