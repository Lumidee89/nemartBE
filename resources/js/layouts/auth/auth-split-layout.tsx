import { HeroDrone } from '@/components/store/hero-drone';
import { Wordmark } from '@/components/store/wordmark';
import { Link } from '@inertiajs/react';

interface AuthLayoutProps {
    children: React.ReactNode;
    title?: string;
    description?: string;
}

export default function AuthSplitLayout({ children, title, description }: AuthLayoutProps) {
    return (
        <div className="storefront bg-canvas text-ink relative grid min-h-dvh lg:grid-cols-2">
            <div className="bg-ink on-ink relative hidden flex-col overflow-hidden p-10 text-white lg:flex">
                <Link href={route('home')} className="relative z-20">
                    <Wordmark inverted />
                </Link>
                <span className="font-display pointer-events-none absolute -right-6 bottom-24 text-[14rem] leading-none font-bold text-white/[0.04] select-none">SECURE</span>
                <HeroDrone className="relative z-10 my-auto w-full [filter:brightness(1.3)_drop-shadow(0_30px_40px_rgba(0,0,0,0.6))]" />
                <div className="relative z-20">
                    <p className="eyebrow">NEMTEK Solutions</p>
                    <p className="font-display mt-2 text-4xl leading-none font-bold uppercase">
                        Security &amp; technology,
                        <br />
                        <span className="text-brand">verified.</span>
                    </p>
                </div>
            </div>
            <div className="flex w-full items-center justify-center px-6 py-12 lg:p-8">
                <div className="mx-auto flex w-full max-w-sm flex-col justify-center space-y-6">
                    <Link href={route('home')} className="flex justify-center lg:hidden">
                        <Wordmark />
                    </Link>
                    <div className="flex flex-col gap-2 text-center">
                        <h1 className="font-display text-3xl font-bold uppercase">{title}</h1>
                        <p className="text-muted-foreground text-sm text-balance">{description}</p>
                    </div>
                    {children}
                </div>
            </div>
        </div>
    );
}
