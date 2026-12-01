import AppLogoIcon from '@/components/app-logo-icon';
import { cn } from '@/lib/utils';

export function Wordmark({ className, inverted = false }: { className?: string; inverted?: boolean }) {
    return (
        <span className={cn('inline-flex items-center gap-2', className)}>
            <AppLogoIcon className={cn('size-7', inverted ? 'text-white [--logo-cut:#0b0c0e]' : 'text-ink')} />
            <span className={cn('font-display text-xl leading-none font-bold tracking-wide', inverted ? 'text-white' : 'text-ink')}>
                NEM<span className="text-brand">ART</span>
            </span>
        </span>
    );
}
