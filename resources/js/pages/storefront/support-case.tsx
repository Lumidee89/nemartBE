import StoreLayout from '@/layouts/store-layout';
import { cn } from '@/lib/utils';
import { Link, useForm } from '@inertiajs/react';

interface Props {
    case: {
        id: string;
        reference: string;
        type_label: string;
        status_label: string;
        resolution: string | null;
        subject: string;
        is_open: boolean;
        order_reference: string | null;
        item: string | null;
        messages: { id: string; body: string; from_staff: boolean; author: string; at: string }[];
    };
}

export default function SupportCase({ case: c }: Props) {
    const form = useForm({ body: '' });
    return (
        <StoreLayout title={c.subject}>
            <div className="mx-auto max-w-3xl px-4 pt-10 sm:px-6">
                <nav className="text-muted-foreground text-xs">
                    <Link href={route('support.index')}>Support</Link> / {c.reference}
                </nav>
                <h1 className="font-display mt-2 text-4xl font-bold uppercase">{c.subject}</h1>
                <p className="text-muted-foreground text-sm">
                    {c.type_label} · {c.status_label}
                    {c.resolution && ` · resolution: ${c.resolution.toLowerCase()}`}
                    {c.order_reference && ` · order ${c.order_reference}`}
                    {c.item && ` · ${c.item}`}
                </p>
                <ol className="mt-8 space-y-3">
                    {c.messages.map((m) => (
                        <li key={m.id} className={cn('max-w-[85%] rounded-2xl p-4 text-sm', m.from_staff ? 'bg-ink text-white' : 'ml-auto bg-white')}>
                            <p className="whitespace-pre-line">{m.body}</p>
                            <p className={cn('mt-2 text-[11px]', m.from_staff ? 'text-white/50' : 'text-neutral-400')}>
                                {m.author} · {new Date(m.at).toLocaleString('en-NG', { dateStyle: 'medium', timeStyle: 'short' })}
                            </p>
                        </li>
                    ))}
                </ol>
                {c.is_open ? (
                    <form
                        className="mt-6 space-y-2"
                        onSubmit={(e) => {
                            e.preventDefault();
                            form.post(route('support.reply', c.id), { preserveScroll: true, onSuccess: () => form.reset() });
                        }}
                    >
                        <textarea rows={3} className="input h-auto py-2" placeholder="Write a reply…" value={form.data.body} onChange={(e) => form.setData('body', e.target.value)} required />
                        <button disabled={form.processing} className="bg-ink rounded-full px-6 py-2.5 text-sm font-semibold text-white disabled:opacity-50">
                            Send
                        </button>
                    </form>
                ) : (
                    <p className="text-muted-foreground mt-6 text-sm">
                        This request is closed. <Link href={route('support.index')} className="underline">Open a new one</Link> if you need more help.
                    </p>
                )}
            </div>
        </StoreLayout>
    );
}
