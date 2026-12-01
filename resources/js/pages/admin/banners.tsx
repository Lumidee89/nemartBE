import { AdminPage } from '@/components/admin/admin-page';
import { StatusPill } from '@/components/admin/status-pill';
import { Btn, Field, Modal, Select, Toggle } from '@/components/admin/ui';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';
import { router, useForm } from '@inertiajs/react';
import { ArrowRight, ImagePlus, Smartphone } from 'lucide-react';
import { useEffect, useMemo, useState } from 'react';

type Theme = 'dark' | 'brand' | 'light';
type LinkType = 'none' | 'category' | 'product' | 'url';

interface Banner {
    id: string;
    title: string;
    subtitle: string | null;
    cta_label: string | null;
    link_type: LinkType;
    link_value: string | null;
    theme: Theme;
    sort_order: number;
    is_active: boolean;
    starts_at: string | null;
    ends_at: string | null;
    image_url: string | null;
    is_live: boolean;
}

interface Props {
    banners: Banner[];
    categories: Option[];
    products: Option[];
    maxActive: number;
}

const themes: Option[] = [
    { value: 'dark', label: 'Dark (ink)' },
    { value: 'brand', label: 'Brand green' },
    { value: 'light', label: 'Light' },
];

const linkTypes: Option[] = [
    { value: 'none', label: 'No link' },
    { value: 'category', label: 'Category' },
    { value: 'product', label: 'Product' },
    { value: 'url', label: 'Web link (https)' },
];

export default function Banners({ banners, categories, products, maxActive }: Props) {
    const [editing, setEditing] = useState<Partial<Banner> | null>(null);
    const live = banners.filter((b) => b.is_live).length;

    return (
        <AdminPage
            title="Home slides"
            breadcrumbs={[{ title: 'Home slides', href: '#' }]}
            actions={<Btn onClick={() => setEditing({ is_active: true, theme: 'dark', link_type: 'none', cta_label: 'Shop now' })}>New slide</Btn>}
        >
            <p className="text-muted-foreground mb-4 flex items-center gap-2 text-sm">
                <Smartphone className="size-4" />
                Shown as a swipeable carousel at the top of the mobile app's home screen. {live} live (the app shows up to {maxActive}). With no slides, the app shows its built-in ones.
            </p>

            {banners.length === 0 ? (
                <div className="bg-card text-muted-foreground rounded-xl border p-10 text-center text-sm">No slides yet. Create one to replace the app's built-in slides.</div>
            ) : (
                <div className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    {banners.map((b) => (
                        <div key={b.id} className="bg-card overflow-hidden rounded-xl border">
                            <SlidePreview title={b.title} subtitle={b.subtitle} cta={b.cta_label} theme={b.theme} image={b.image_url} />
                            <div className="flex items-center justify-between gap-2 p-3">
                                <div className="min-w-0">
                                    <div className="flex items-center gap-2">
                                        <StatusPill value={b.is_live ? 'LIVE' : b.is_active ? 'SCHEDULED' : 'INACTIVE'} />
                                        <span className="text-muted-foreground text-xs">#{b.sort_order}</span>
                                    </div>
                                    <p className="text-muted-foreground mt-1 truncate text-xs">
                                        {b.link_type === 'none' ? 'No link' : `${b.link_type}: ${b.link_value}`}
                                        {(b.starts_at || b.ends_at) && ` · ${b.starts_at?.replace('T', ' ') ?? 'now'} → ${b.ends_at?.replace('T', ' ') ?? 'no end'}`}
                                    </p>
                                </div>
                                <div className="flex shrink-0 gap-3">
                                    <button className="text-xs underline" onClick={() => setEditing(b)}>
                                        Edit
                                    </button>
                                    <button className="text-xs text-red-600 underline" onClick={() => confirm(`Delete slide “${b.title}”?`) && router.delete(route('admin.banners.destroy', b.id), { preserveScroll: true })}>
                                        Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    ))}
                </div>
            )}

            {editing && <BannerForm initial={editing} categories={categories} products={products} onClose={() => setEditing(null)} />}
        </AdminPage>
    );
}

/** Mirrors the app's slide styling so staff see roughly what customers will. */
function SlidePreview({ title, subtitle, cta, theme, image }: { title: string; subtitle: string | null; cta: string | null; theme: Theme; image: string | null }) {
    const onDark = !!image || theme === 'dark';
    return (
        <div
            className={cn('relative flex aspect-[2/1] flex-col justify-end overflow-hidden p-5', !image && theme === 'dark' && 'bg-[#0B0C0E]', !image && theme === 'brand' && 'bg-[#7CC21F]', !image && theme === 'light' && 'bg-white')}
            style={image ? { backgroundImage: `url(${image})`, backgroundSize: 'cover', backgroundPosition: 'center' } : undefined}
        >
            {image && <div className="absolute inset-0 bg-gradient-to-r from-black/75 via-black/40 to-transparent" />}
            {!image && <div className={cn('absolute -top-10 -right-10 size-40 rounded-full', theme === 'brand' ? 'bg-white/20' : 'bg-[#7CC21F]/25')} />}
            <div className="relative max-w-[75%]">
                <p className={cn('text-lg leading-tight font-bold', onDark ? 'text-white' : 'text-[#0B0C0E]')}>{title || 'Slide title'}</p>
                {subtitle && <p className={cn('mt-1 line-clamp-2 text-xs', onDark ? 'text-white/75' : 'text-[#0B0C0E]/70')}>{subtitle}</p>}
                {cta && (
                    <span className={cn('mt-3 inline-flex items-center gap-1 rounded-full px-3 py-1.5 text-xs font-semibold', theme === 'brand' && !image ? 'bg-[#0B0C0E] text-white' : 'bg-[#7CC21F] text-[#0B0C0E]')}>
                        {cta} <ArrowRight className="size-3" />
                    </span>
                )}
            </div>
        </div>
    );
}

function BannerForm({ initial, categories, products, onClose }: { initial: Partial<Banner>; categories: Option[]; products: Option[]; onClose: () => void }) {
    const form = useForm<{
        title: string;
        subtitle: string;
        cta_label: string;
        link_type: LinkType;
        link_value: string;
        theme: Theme;
        sort_order: string;
        is_active: boolean;
        starts_at: string;
        ends_at: string;
        image: File | null;
        remove_image: boolean;
        _method?: string;
    }>({
        title: initial.title ?? '',
        subtitle: initial.subtitle ?? '',
        cta_label: initial.cta_label ?? '',
        link_type: initial.link_type ?? 'none',
        link_value: initial.link_value ?? '',
        theme: initial.theme ?? 'dark',
        sort_order: initial.sort_order !== undefined ? String(initial.sort_order) : '',
        is_active: initial.is_active ?? true,
        starts_at: initial.starts_at ?? '',
        ends_at: initial.ends_at ?? '',
        image: null,
        remove_image: false,
    });

    // Local preview of a newly picked file.
    const [picked, setPicked] = useState<string | null>(null);
    useEffect(() => {
        if (!form.data.image) return setPicked(null);
        const url = URL.createObjectURL(form.data.image);
        setPicked(url);
        return () => URL.revokeObjectURL(url);
    }, [form.data.image]);
    const previewImage = picked ?? (form.data.remove_image ? null : (initial.image_url ?? null));

    const linkOptions = useMemo(() => (form.data.link_type === 'category' ? categories : form.data.link_type === 'product' ? products : []), [form.data.link_type, categories, products]);

    const submit = (e: React.FormEvent) => {
        e.preventDefault();
        const opts = { forceFormData: true, preserveScroll: true, onSuccess: onClose };
        if (initial.id) {
            // Multipart uploads must be POST; Laravel reads _method=PUT.
            form.transform((d) => ({ ...d, _method: 'put' }));
            form.post(route('admin.banners.update', initial.id), opts);
        } else {
            form.post(route('admin.banners.store'), opts);
        }
    };

    return (
        <Modal open onClose={onClose} title={initial.id ? 'Edit slide' : 'New slide'}>
            <form onSubmit={submit} className="max-h-[75vh] space-y-3 overflow-y-auto pr-1">
                <div className="overflow-hidden rounded-xl border">
                    <SlidePreview title={form.data.title} subtitle={form.data.subtitle || null} cta={form.data.cta_label || null} theme={form.data.theme} image={previewImage} />
                </div>

                <Field label="Title" error={form.errors.title}>
                    <input className="input" maxLength={80} value={form.data.title} onChange={(e) => form.setData('title', e.target.value)} required />
                </Field>
                <Field label="Subtitle" error={form.errors.subtitle}>
                    <input className="input" maxLength={160} value={form.data.subtitle} onChange={(e) => form.setData('subtitle', e.target.value)} />
                </Field>
                <div className="grid gap-3 sm:grid-cols-2">
                    <Field label="Button label" error={form.errors.cta_label}>
                        <input className="input" maxLength={30} placeholder="Shop now" value={form.data.cta_label} onChange={(e) => form.setData('cta_label', e.target.value)} />
                    </Field>
                    <Field label="Colour theme" error={form.errors.theme}>
                        <Select value={form.data.theme} onChange={(v) => form.setData('theme', v as Theme)} options={themes} />
                    </Field>
                </div>

                <div className="grid gap-3 sm:grid-cols-2">
                    <Field label="Opens" error={form.errors.link_type}>
                        <Select value={form.data.link_type} onChange={(v) => form.setData((d) => ({ ...d, link_type: v as LinkType, link_value: '' }))} options={linkTypes} />
                    </Field>
                    {form.data.link_type === 'url' ? (
                        <Field label="Link" error={form.errors.link_value}>
                            <input className="input" type="url" placeholder="https://" value={form.data.link_value} onChange={(e) => form.setData('link_value', e.target.value)} required />
                        </Field>
                    ) : form.data.link_type !== 'none' ? (
                        <Field label={form.data.link_type === 'category' ? 'Category' : 'Product'} error={form.errors.link_value}>
                            <Select value={form.data.link_value} onChange={(v) => form.setData('link_value', v)} options={linkOptions} placeholder="Choose…" required />
                        </Field>
                    ) : null}
                </div>

                <Field label="Image (optional, wide, at least 600×300; 1200×600 works best)" error={form.errors.image}>
                    <label className="hover:bg-muted/50 flex cursor-pointer items-center gap-2 rounded-lg border border-dashed p-3 text-sm">
                        <ImagePlus className="size-4" />
                        <span className="truncate">{form.data.image ? form.data.image.name : previewImage ? 'Replace image' : 'Choose JPEG, PNG or WebP (max 5 MB)'}</span>
                        <input type="file" accept="image/jpeg,image/png,image/webp" className="sr-only" onChange={(e) => form.setData((d) => ({ ...d, image: e.target.files?.[0] ?? null, remove_image: false }))} />
                    </label>
                </Field>
                {initial.image_url && !form.data.image && <Toggle checked={form.data.remove_image} onChange={(v) => form.setData('remove_image', v)} label="Remove current image (use the colour theme)" />}

                <div className="grid gap-3 sm:grid-cols-3">
                    <Field label="Order" error={form.errors.sort_order}>
                        <input className="input" type="number" min={0} placeholder="Auto" value={form.data.sort_order} onChange={(e) => form.setData('sort_order', e.target.value)} />
                    </Field>
                    <Field label="Starts (optional)" error={form.errors.starts_at}>
                        <input className="input" type="datetime-local" value={form.data.starts_at} onChange={(e) => form.setData('starts_at', e.target.value)} />
                    </Field>
                    <Field label="Ends (optional)" error={form.errors.ends_at}>
                        <input className="input" type="datetime-local" value={form.data.ends_at} onChange={(e) => form.setData('ends_at', e.target.value)} />
                    </Field>
                </div>
                <Toggle checked={form.data.is_active} onChange={(v) => form.setData('is_active', v)} label="Active" />

                <Btn disabled={form.processing} className="w-full">
                    {form.processing ? 'Saving…' : 'Save slide'}
                </Btn>
            </form>
        </Modal>
    );
}
