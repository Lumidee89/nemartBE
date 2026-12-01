import type { SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { CheckCircle2, X, XCircle } from 'lucide-react';
import { useEffect, useState } from 'react';

export function FlashToast() {
    const { flash } = usePage<SharedData>().props;
    const [visible, setVisible] = useState<{ type: 'success' | 'error'; message: string } | null>(null);

    useEffect(() => {
        if (flash.error) setVisible({ type: 'error', message: flash.error });
        else if (flash.success) setVisible({ type: 'success', message: flash.success });
        else return;
        const t = setTimeout(() => setVisible(null), 4500);
        return () => clearTimeout(t);
    }, [flash.success, flash.error]);

    if (!visible) return null;

    return (
        <div role="status" aria-live="polite" className="fixed inset-x-4 bottom-4 z-[60] flex justify-center sm:inset-x-auto sm:right-6 sm:bottom-6">
            <div className="bg-ink flex max-w-md items-start gap-3 rounded-2xl px-4 py-3 text-sm text-white shadow-2xl">
                {visible.type === 'success' ? <CheckCircle2 className="text-brand mt-0.5 size-4 shrink-0" /> : <XCircle className="mt-0.5 size-4 shrink-0 text-red-400" />}
                <p className="flex-1">{visible.message}</p>
                <button onClick={() => setVisible(null)} aria-label="Dismiss" className="text-white/60 hover:text-white">
                    <X className="size-4" />
                </button>
            </div>
        </div>
    );
}
