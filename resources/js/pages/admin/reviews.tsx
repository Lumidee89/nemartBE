import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, FilterChips } from '@/components/admin/ui';
import { Pagination } from '@/components/store/pagination';
import type { PageLink } from '@/types';
import { router } from '@inertiajs/react';

interface R {
    id: string;
    rating: number;
    title: string | null;
    body: string | null;
    status: string;
    product: { name: string; slug: string } | null;
    author: string | null;
    email: string | null;
    at: string;
}

export default function Reviews({ reviews, status }: { reviews: { data: R[]; links: PageLink[] }; status: string }) {
    const moderate = (id: string, s: string) => router.post(route('admin.reviews.moderate', id), { status: s }, { preserveScroll: true });
    return (
        <AdminPage title="Review moderation" breadcrumbs={[{ title: 'Reviews', href: '#' }]}>
            <FilterChips value={status} options={[{ value: 'PENDING', label: 'Pending' }, { value: 'APPROVED', label: 'Approved' }, { value: 'REJECTED', label: 'Rejected' }, { value: 'ALL', label: 'All' }]} routeName="admin.reviews.index" />
            <div className="space-y-3">
                {reviews.data.length === 0 && <p className="bg-card text-muted-foreground rounded-xl border p-10 text-center text-sm">Nothing to moderate.</p>}
                {reviews.data.map((r) => (
                    <article key={r.id} className="bg-card rounded-xl border p-4">
                        <div className="flex flex-wrap items-start justify-between gap-2">
                            <div>
                                <p className="text-amber-500">{'★'.repeat(r.rating)}{'☆'.repeat(5 - r.rating)}</p>
                                <p className="font-semibold">{r.title ?? 'No title'}</p>
                                <a href={r.product ? route('products.show', r.product.slug) : '#'} target="_blank" rel="noreferrer" className="text-muted-foreground text-xs underline">
                                    {r.product?.name}
                                </a>
                            </div>
                            <StatusPill value={r.status} />
                        </div>
                        {r.body && <p className="mt-2 text-sm whitespace-pre-line">{r.body}</p>}
                        <div className="mt-3 flex flex-wrap items-center justify-between gap-2">
                            <span className="text-muted-foreground text-xs">
                                {r.author} ({r.email}) · {r.at} · verified purchaser
                            </span>
                            <span className="flex gap-2">
                                {r.status !== 'APPROVED' && (
                                    <Btn variant="brand" onClick={() => moderate(r.id, 'APPROVED')}>
                                        Approve
                                    </Btn>
                                )}
                                {r.status !== 'REJECTED' && (
                                    <Btn variant="outline" onClick={() => moderate(r.id, 'REJECTED')}>
                                        Reject
                                    </Btn>
                                )}
                            </span>
                        </div>
                    </article>
                ))}
            </div>
            <Pagination links={reviews.links} />
        </AdminPage>
    );
}
