import { cn } from '@/lib/utils';
import type { PageLink } from '@/types';
import { Link } from '@inertiajs/react';

export function Pagination({ links }: { links?: PageLink[] }) {
    if (!links || links.length <= 3) return null;

    return (
        <nav className="mt-10 flex flex-wrap items-center justify-center gap-1.5" aria-label="Pagination">
            {links.map((link, i) => {
                const label = link.label.replace('&laquo;', '‹').replace('&raquo;', '›').replace(' Previous', '').replace('Next ', '');
                return link.url ? (
                    <Link
                        key={i}
                        href={link.url}
                        preserveScroll
                        className={cn(
                            'min-w-9 rounded-full px-3 py-1.5 text-center text-sm transition',
                            link.active ? 'bg-ink text-white' : 'bg-white hover:bg-neutral-100',
                        )}
                    >
                        {label}
                    </Link>
                ) : (
                    <span key={i} className="min-w-9 px-3 py-1.5 text-center text-sm text-neutral-300">
                        {label}
                    </span>
                );
            })}
        </nav>
    );
}
