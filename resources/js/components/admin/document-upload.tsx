import InputError from '@/components/input-error';
import { useForm } from '@inertiajs/react';
import { FormEvent, useRef } from 'react';

const TYPES = [
    ['END_USER_CERTIFICATE', 'End-User Certificate'],
    ['IMPORT_PERMIT', 'Import permit'],
    ['LICENSE', 'Licence'],
    ['TEST_CERTIFICATE', 'Test certificate'],
    ['OTHER', 'Other'],
];

/** Attach a compliance document (stored privately, never in public/). */
export function DocumentUpload({ productId }: { productId: string }) {
    const fileInput = useRef<HTMLInputElement>(null);
    const form = useForm<{ type: string; title: string; document_number: string; expires_at: string; file: File | null }>({
        type: 'END_USER_CERTIFICATE',
        title: '',
        document_number: '',
        expires_at: '',
        file: null,
    });

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.post(route('admin.products.documents.store', productId), {
            forceFormData: true,
            preserveScroll: true,
            onSuccess: () => {
                form.reset();
                if (fileInput.current) fileInput.current.value = '';
            },
        });
    };

    return (
        <form onSubmit={submit} className="mt-4 space-y-2 border-t pt-4">
            <p className="text-muted-foreground text-xs font-medium">Attach document</p>
            <select className="input" value={form.data.type} onChange={(e) => form.setData('type', e.target.value)} aria-label="Document type">
                {TYPES.map(([v, l]) => (
                    <option key={v} value={v}>
                        {l}
                    </option>
                ))}
            </select>
            <input className="input" placeholder="Title, e.g. EUC — Lagos State Police" value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
            <div className="grid grid-cols-2 gap-2">
                <input className="input" placeholder="Document no." value={form.data.document_number} onChange={(e) => form.setData('document_number', e.target.value)} />
                <input className="input" type="date" aria-label="Expiry date" value={form.data.expires_at} onChange={(e) => form.setData('expires_at', e.target.value)} />
            </div>
            <input
                ref={fileInput}
                type="file"
                accept="application/pdf,image/jpeg,image/png"
                onChange={(e) => form.setData('file', e.target.files?.[0] ?? null)}
                className="file:bg-muted block w-full text-xs file:mr-3 file:rounded-md file:border-0 file:px-3 file:py-1.5"
                required
            />
            <InputError message={form.errors.file ?? form.errors.title ?? form.errors.expires_at} />
            <p className="text-muted-foreground text-[11px]">PDF, JPEG or PNG · up to 10 MB · stored privately.</p>
            <button disabled={form.processing} className="w-full rounded-lg border px-4 py-2 text-sm font-semibold disabled:opacity-50">
                {form.processing ? 'Uploading…' : 'Upload document'}
            </button>
        </form>
    );
}
