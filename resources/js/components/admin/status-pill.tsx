import { humanize } from '@/lib/format';
import { cn } from '@/lib/utils';

const TONES: Record<string, string> = {
    PUBLISHED: 'bg-brand-50 text-brand-600',
    LIVE: 'bg-brand-50 text-brand-600',
    DUPLICATE: 'bg-amber-50 text-amber-700',
    SCHEDULED: 'bg-sky-50 text-sky-700',
    INACTIVE: 'bg-neutral-100 text-neutral-400',
    APPROVED: 'bg-brand-50 text-brand-600',
    IN_STOCK: 'bg-brand-50 text-brand-600',
    NOT_REQUIRED: 'bg-neutral-100 text-neutral-500',
    DRAFT: 'bg-neutral-100 text-neutral-600',
    ARCHIVED: 'bg-neutral-100 text-neutral-400',
    LOW_STOCK: 'bg-amber-50 text-amber-700',
    PENDING_REVIEW: 'bg-amber-50 text-amber-700',
    DOCUMENTS_REQUIRED: 'bg-amber-50 text-amber-700',
    SUBMITTED: 'bg-amber-50 text-amber-700',
    UNDER_REVIEW: 'bg-sky-50 text-sky-700',
    QUOTED: 'bg-sky-50 text-sky-700',
    AVAILABLE_ON_ORDER: 'bg-sky-50 text-sky-700',
    OUT_OF_STOCK: 'bg-red-50 text-red-600',
    REJECTED: 'bg-red-50 text-red-600',
    EXPIRED: 'bg-red-50 text-red-600',
    DISCONTINUED: 'bg-red-50 text-red-600',
    UNVERIFIED: 'bg-neutral-100 text-neutral-500',
    RESTRICTED: 'bg-orange-50 text-orange-700',
    CONTROLLED: 'bg-red-50 text-red-700',
    STANDARD: 'bg-neutral-100 text-neutral-500',
};

export function StatusPill({ value, className }: { value: string; className?: string }) {
    return <span className={cn('inline-flex rounded-full px-2 py-0.5 text-[11px] font-medium whitespace-nowrap', TONES[value] ?? 'bg-neutral-100 text-neutral-600', className)}>{humanize(value)}</span>;
}
