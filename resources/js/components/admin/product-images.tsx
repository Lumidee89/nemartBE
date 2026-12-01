import InputError from '@/components/input-error';
import { cn } from '@/lib/utils';
import { router, useForm } from '@inertiajs/react';
import { ChevronLeft, ChevronRight, ImagePlus, Star, Trash2, UploadCloud } from 'lucide-react';
import { DragEvent, useRef, useState } from 'react';
import { Panel } from './admin-page';

export interface AdminImage {
    id: string;
    url: string;
    alt: string | null;
    is_primary: boolean;
    width: number | null;
    height: number | null;
    bytes: number | null;
}

const MAX = 12;
const ACCEPT = 'image/jpeg,image/png,image/webp';

/** Upload, order, set primary and delete product images (stored in public/media). */
export function ProductImages({ productId, images, editable }: { productId: string; images: AdminImage[]; editable: boolean }) {
    const input = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);
    const form = useForm<{ images: File[] }>({ images: [] });
    const errors = form.errors as Record<string, string>;
    const errorList = Object.values(errors);

    const upload = (files: FileList | File[]) => {
        const list = Array.from(files).filter((f) => ACCEPT.split(',').includes(f.type));
        if (!list.length) return;
        form.setData('images', list);
        router.post(
            route('admin.products.images.store', productId),
            { images: list },
            {
                forceFormData: true,
                preserveScroll: true,
                onStart: () => form.clearErrors(),
                onError: (e) => form.setError(e as Record<string, string>),
                onFinish: () => {
                    form.reset();
                    if (input.current) input.current.value = '';
                },
            },
        );
    };

    const onDrop = (e: DragEvent) => {
        e.preventDefault();
        setDragging(false);
        if (editable) upload(e.dataTransfer.files);
    };

    const move = (index: number, dir: -1 | 1) => {
        const order = images.map((i) => i.id);
        const target = index + dir;
        if (target < 0 || target >= order.length) return;
        [order[index], order[target]] = [order[target], order[index]];
        router.post(route('admin.products.images.reorder', productId), { order }, { preserveScroll: true });
    };

    return (
        <Panel title={`Images (${images.length}/${MAX})`}>
            {images.length > 0 && (
                <ul className="mb-4 grid grid-cols-3 gap-2">
                    {images.map((img, i) => (
                        <li key={img.id} className={cn('group bg-muted relative aspect-square overflow-hidden rounded-lg border', img.is_primary && 'ring-brand ring-2')}>
                            <img src={img.url} alt={img.alt ?? ''} className="h-full w-full object-contain" loading="lazy" />
                            {img.is_primary && <span className="bg-ink text-brand absolute top-1 left-1 rounded px-1.5 py-0.5 text-[9px] font-semibold">PRIMARY</span>}
                            {editable && (
                                <div className="absolute inset-x-0 bottom-0 flex justify-between bg-black/60 p-1 opacity-0 transition group-focus-within:opacity-100 group-hover:opacity-100">
                                    <IconBtn label="Move left" onClick={() => move(i, -1)} disabled={i === 0}>
                                        <ChevronLeft className="size-3.5" />
                                    </IconBtn>
                                    {!img.is_primary && (
                                        <IconBtn label="Make primary" onClick={() => router.post(route('admin.products.images.primary', [productId, img.id]), {}, { preserveScroll: true })}>
                                            <Star className="size-3.5" />
                                        </IconBtn>
                                    )}
                                    <IconBtn
                                        label="Delete image"
                                        onClick={() => confirm('Delete this image?') && router.delete(route('admin.products.images.destroy', [productId, img.id]), { preserveScroll: true })}
                                    >
                                        <Trash2 className="size-3.5" />
                                    </IconBtn>
                                    <IconBtn label="Move right" onClick={() => move(i, 1)} disabled={i === images.length - 1}>
                                        <ChevronRight className="size-3.5" />
                                    </IconBtn>
                                </div>
                            )}
                        </li>
                    ))}
                </ul>
            )}

            {editable && images.length < MAX && (
                <div
                    onDragOver={(e) => {
                        e.preventDefault();
                        setDragging(true);
                    }}
                    onDragLeave={() => setDragging(false)}
                    onDrop={onDrop}
                    className={cn('rounded-lg border-2 border-dashed p-5 text-center transition', dragging ? 'border-brand bg-brand-50' : 'border-border')}
                >
                    {form.processing ? (
                        <p className="text-muted-foreground flex items-center justify-center gap-2 text-sm">
                            <UploadCloud className="size-4 animate-pulse" /> Uploading {form.data.images.length} image(s)…
                        </p>
                    ) : (
                        <>
                            <ImagePlus className="text-muted-foreground mx-auto size-6" />
                            <p className="mt-2 text-sm">
                                Drop images here or{' '}
                                <button type="button" onClick={() => input.current?.click()} className="font-semibold underline">
                                    browse
                                </button>
                            </p>
                            <p className="text-muted-foreground mt-1 text-[11px]">JPEG, PNG or WebP · up to 5 MB · min 200px. Images are optimised automatically.</p>
                        </>
                    )}
                    <input ref={input} type="file" accept={ACCEPT} multiple hidden onChange={(e) => e.target.files && upload(e.target.files)} />
                </div>
            )}
            {errorList.length > 0 && <InputError className="mt-2" message={errorList[0]} />}
            {images.length === 0 && !editable && <p className="text-muted-foreground text-sm">No images yet.</p>}
        </Panel>
    );
}

function IconBtn({ label, onClick, disabled, children }: { label: string; onClick: () => void; disabled?: boolean; children: React.ReactNode }) {
    return (
        <button type="button" title={label} aria-label={label} onClick={onClick} disabled={disabled} className="rounded p-1 text-white hover:bg-white/20 disabled:opacity-30">
            {children}
        </button>
    );
}
