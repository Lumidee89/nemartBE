import { FlashToast } from '@/components/store/flash-toast';
import AppLayout from '@/layouts/app-layout';
import type { BreadcrumbItem } from '@/types';
import { Head } from '@inertiajs/react';

export function AdminPage({ title, breadcrumbs, actions, children }: { title: string; breadcrumbs?: BreadcrumbItem[]; actions?: React.ReactNode; children: React.ReactNode }) {
    return (
        <AppLayout breadcrumbs={breadcrumbs ?? [{ title, href: '#' }]}>
            <Head title={`${title} · Admin`} />
            <div className="flex flex-1 flex-col gap-6 p-4 md:p-6">
                <div className="flex flex-wrap items-center justify-between gap-3">
                    <h1 className="font-display text-2xl font-bold tracking-wide uppercase">{title}</h1>
                    {actions}
                </div>
                {children}
            </div>
            <FlashToast />
        </AppLayout>
    );
}

export function Panel({ title, children, className = '', actions }: { title?: string; children: React.ReactNode; className?: string; actions?: React.ReactNode }) {
    return (
        <section className={`bg-card rounded-xl border p-5 ${className}`}>
            {(title || actions) && (
                <div className="mb-4 flex items-center justify-between gap-2">
                    {title && <h2 className="text-sm font-semibold">{title}</h2>}
                    {actions}
                </div>
            )}
            {children}
        </section>
    );
}
