import { cn } from '@/lib/utils';

export function SectionHeading({ eyebrow, title, subtitle, align = 'center', className }: { eyebrow?: string; title: string; subtitle?: string; align?: 'center' | 'left'; className?: string }) {
    return (
        <div className={cn(align === 'center' ? 'mx-auto max-w-2xl text-center' : 'max-w-xl', className)}>
            {eyebrow && <p className="eyebrow">{eyebrow}</p>}
            <h2 className="font-display mt-2 text-3xl font-bold tracking-tight uppercase sm:text-4xl">{title}</h2>
            {subtitle && <p className="text-muted-foreground mt-3 text-sm sm:text-base">{subtitle}</p>}
        </div>
    );
}
