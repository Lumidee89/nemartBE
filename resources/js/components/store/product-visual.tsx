import { cn } from '@/lib/utils';
import { CategoryIcon, iconForSlug } from './category-icon';

interface Props {
    src?: string | null;
    alt: string;
    categorySlug?: string | null;
    className?: string;
    size?: 'sm' | 'md' | 'lg';
}

/**
 * Product image with a branded fallback illustration for products that have
 * no media yet (soft spotlight + category glyph), so the grid never shows a broken image.
 */
export function ProductVisual({ src, alt, categorySlug, className, size = 'md' }: Props) {
    if (src) {
        return <img src={src} alt={alt} loading="lazy" className={cn('h-full w-full object-contain', className)} />;
    }

    const iconSize = { sm: 'size-8', md: 'size-14', lg: 'size-28' }[size];

    return (
        <div role="img" aria-label={alt} className={cn('relative flex h-full w-full items-center justify-center overflow-hidden', className)}>
            <div className="absolute inset-x-[18%] bottom-[14%] h-[10%] rounded-[100%] bg-black/10 blur-md" />
            <div className="from-white to-canvas relative flex aspect-square w-[58%] items-center justify-center rounded-full bg-gradient-to-b shadow-[inset_0_-12px_24px_rgba(0,0,0,0.06)]">
                <CategoryIcon icon={iconForSlug(categorySlug)} className={cn('text-ink-700', iconSize)} strokeWidth={1.25} />
                <span className="bg-brand absolute right-[22%] bottom-[24%] size-2 rounded-full shadow-[0_0_10px_2px] shadow-brand/60" />
            </div>
        </div>
    );
}
