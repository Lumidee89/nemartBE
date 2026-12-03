import StoreLayout from '@/layouts/store-layout';

/** Shared shell for the privacy policy and account deletion pages. */
export function LegalPage({ title, updated, children }: { title: string; updated: string; children: React.ReactNode }) {
    return (
        <StoreLayout title={title}>
            <article className="mx-auto max-w-3xl px-4 py-12 sm:px-6">
                <p className="eyebrow">NEMART · NEMTEK SOLUTIONS LTD</p>
                <h1 className="font-display mt-2 text-4xl font-bold tracking-tight">{title}</h1>
                <p className="text-muted-foreground mt-2 text-sm">Last updated {updated}</p>
                <div className="mt-8 space-y-4 text-[15px] leading-7 text-neutral-700 [&_a]:font-medium [&_a]:text-ink [&_a]:underline [&_h2]:font-display [&_h2]:mt-10 [&_h2]:text-xl [&_h2]:font-semibold [&_h2]:text-ink [&_li]:ml-5 [&_li]:list-disc [&_ol>li]:list-decimal [&_strong]:text-ink">
                    {children}
                </div>
            </article>
        </StoreLayout>
    );
}

export const CONTACT_EMAIL = 'info@nemteksolutionsltd.com.ng';
