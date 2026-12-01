import { AdminPage } from '@/components/admin/admin-page';
import StoreLayout from '@/layouts/store-layout';
import { cn } from '@/lib/utils';
import type { PageLink } from '@/types';
import { Link, router } from '@inertiajs/react';
import { Bell, CheckCheck, FileText, LifeBuoy, Package, ShieldCheck, ShoppingBag } from 'lucide-react';

interface N {
    id: string;
    title: string;
    body: string;
    url: string;
    kind: string;
    read: boolean;
    at: string;
}

const ICON: Record<string, React.ComponentType<{ className?: string }>> = { order: ShoppingBag, quotation: FileText, rfq: FileText, support: LifeBuoy, compliance: ShieldCheck, inventory: Package };

export default function Notifications({ notifications, links, isStaff }: { notifications: N[]; links: PageLink[]; isStaff: boolean }) {
    const body = (
        <div className="space-y-3">
            <div className="flex justify-end">
                <button onClick={() => router.post(route('notifications.read-all'), {}, { preserveScroll: true })} className="inline-flex items-center gap-1.5 text-sm font-medium">
                    <CheckCheck className="size-4" /> Mark all as read
                </button>
            </div>
            {notifications.length === 0 ? (
                <div className="rounded-2xl border bg-white p-12 text-center dark:bg-transparent">
                    <Bell className="mx-auto size-8 text-neutral-400" />
                    <p className="mt-3 font-semibold">You're all caught up</p>
                </div>
            ) : (
                <ul className="space-y-2">
                    {notifications.map((n) => {
                        const Icon = ICON[n.kind] ?? Bell;
                        return (
                            <li key={n.id}>
                                <button
                                    onClick={() => router.post(route('notifications.read', n.id))}
                                    className={cn('flex w-full items-start gap-3 rounded-2xl border p-4 text-left transition hover:shadow-sm', n.read ? 'bg-white/60 dark:bg-transparent' : 'bg-white dark:bg-neutral-900')}
                                >
                                    <span className={cn('flex size-9 shrink-0 items-center justify-center rounded-full', n.read ? 'bg-neutral-100 text-neutral-500 dark:bg-neutral-800' : 'bg-ink text-brand')}>
                                        <Icon className="size-4" />
                                    </span>
                                    <span className="min-w-0 flex-1">
                                        <span className={cn('block text-sm', !n.read && 'font-semibold')}>{n.title}</span>
                                        <span className="text-muted-foreground block text-sm">{n.body}</span>
                                        <span className="text-muted-foreground mt-1 block text-xs">{new Date(n.at).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short' })}</span>
                                    </span>
                                    {!n.read && <span className="bg-brand mt-1.5 size-2 rounded-full" aria-label="Unread" />}
                                </button>
                            </li>
                        );
                    })}
                </ul>
            )}
            {links.length > 3 && (
                <nav className="flex flex-wrap justify-center gap-1.5">
                    {links.map((l, i) =>
                        l.url ? (
                            <Link key={i} href={l.url} className={cn('rounded-full px-3 py-1.5 text-sm', l.active ? 'bg-ink text-white' : 'bg-white')} dangerouslySetInnerHTML={{ __html: l.label }} />
                        ) : null,
                    )}
                </nav>
            )}
        </div>
    );

    return isStaff ? (
        <AdminPage title="Notifications" breadcrumbs={[{ title: 'Notifications', href: '#' }]}>
            <div className="max-w-3xl">{body}</div>
        </AdminPage>
    ) : (
        <StoreLayout title="Notifications">
            <div className="mx-auto max-w-3xl px-4 pt-10 sm:px-6">
                <p className="eyebrow">Inbox</p>
                <h1 className="font-display mt-1 mb-6 text-5xl font-bold uppercase">Notifications</h1>
                {body}
            </div>
        </StoreLayout>
    );
}
