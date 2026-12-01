import { cn } from '@/lib/utils';
import { Link } from '@inertiajs/react';
import { ArrowRight } from 'lucide-react';

/** Black pill with a lime arrow — the primary CTA from the web UI reference. */
export function ArrowButton({ href, children, className, variant = 'ink' }: { href: string; children: React.ReactNode; className?: string; variant?: 'ink' | 'light' }) {
    return (
        <Link
            href={href}
            className={cn(
                'group inline-flex items-center gap-3 rounded-full px-6 py-3 text-sm font-semibold transition',
                variant === 'ink' ? 'bg-ink hover:bg-ink-700 text-white' : 'text-ink bg-white hover:bg-neutral-100',
                className,
            )}
        >
            {children}
            <ArrowRight className="text-brand size-4 transition-transform group-hover:translate-x-0.5" />
        </Link>
    );
}
