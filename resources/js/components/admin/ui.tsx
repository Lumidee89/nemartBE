import InputError from '@/components/input-error';
import { cn } from '@/lib/utils';
import type { Option } from '@/types';
import { router } from '@inertiajs/react';

export function Field({ label, error, className, children }: { label: string; error?: string; className?: string; children: React.ReactNode }) {
    return (
        <label className={cn('block', className)}>
            <span className="text-muted-foreground mb-1.5 block text-xs font-medium">{label}</span>
            {children}
            <InputError message={error} className="mt-1" />
        </label>
    );
}

export function Select({ value, onChange, options, placeholder, className, ...rest }: { value: string; onChange: (v: string) => void; options: Option[]; placeholder?: string; className?: string; required?: boolean; disabled?: boolean; 'aria-label'?: string }) {
    return (
        <select className={cn('input', className)} value={value} onChange={(e) => onChange(e.target.value)} {...rest}>
            {placeholder !== undefined && <option value="">{placeholder}</option>}
            {options.map((o) => (
                <option key={o.value} value={o.value}>
                    {o.label}
                </option>
            ))}
        </select>
    );
}

export function Toggle({ checked, onChange, label }: { checked: boolean; onChange: (v: boolean) => void; label: string }) {
    return (
        <label className="flex cursor-pointer items-center gap-2 text-sm">
            <input type="checkbox" checked={checked} onChange={(e) => onChange(e.target.checked)} />
            {label}
        </label>
    );
}

export function FilterChips({ value, options, routeName, param = 'status', extra = {} }: { value?: string | null; options: Option[]; routeName: string; param?: string; extra?: Record<string, string | undefined> }) {
    return (
        <div className="flex flex-wrap gap-2">
            {options.map((s) => (
                <button
                    key={s.value}
                    onClick={() => router.get(route(routeName), { ...extra, [param]: s.value || undefined }, { preserveState: true })}
                    className={cn('rounded-full border px-3 py-1 text-xs', (value ?? '') === s.value ? 'bg-ink border-ink text-white' : 'bg-card')}
                >
                    {s.label}
                </button>
            ))}
        </div>
    );
}

export function Btn({ children, variant = 'ink', className, ...props }: React.ButtonHTMLAttributes<HTMLButtonElement> & { variant?: 'ink' | 'outline' | 'danger' | 'brand' }) {
    const styles = {
        ink: 'bg-ink text-white',
        outline: 'border bg-card',
        danger: 'bg-red-600 text-white',
        brand: 'bg-brand text-ink',
    }[variant];
    return (
        <button className={cn('rounded-lg px-4 py-2 text-sm font-semibold disabled:opacity-50', styles, className)} {...props}>
            {children}
        </button>
    );
}

export function Table({ head, children, minWidth = 720, empty }: { head: string[]; children: React.ReactNode; minWidth?: number; empty?: string | false }) {
    return (
        <div className="bg-card overflow-x-auto rounded-xl border">
            <table className="w-full text-sm" style={{ minWidth }}>
                <thead className="text-muted-foreground border-b text-left text-xs">
                    <tr>
                        {head.map((h, i) => (
                            <th key={i} className="p-3 font-medium">
                                {h}
                            </th>
                        ))}
                    </tr>
                </thead>
                <tbody className="divide-y">
                    {children}
                    {empty && (
                        <tr>
                            <td colSpan={head.length} className="text-muted-foreground p-10 text-center">
                                {empty}
                            </td>
                        </tr>
                    )}
                </tbody>
            </table>
        </div>
    );
}

export function Modal({ open, onClose, title, children }: { open: boolean; onClose: () => void; title: string; children: React.ReactNode }) {
    if (!open) return null;
    return (
        <div className="fixed inset-0 z-50 flex items-end justify-center sm:items-center" role="dialog" aria-modal="true" aria-label={title}>
            <div className="absolute inset-0 bg-black/40" onClick={onClose} />
            <div className="bg-background relative max-h-[90vh] w-full max-w-lg overflow-y-auto rounded-t-2xl p-6 shadow-2xl sm:rounded-2xl">
                <div className="mb-4 flex items-center justify-between">
                    <h2 className="font-display text-lg font-bold uppercase">{title}</h2>
                    <button onClick={onClose} className="text-muted-foreground text-sm" aria-label="Close">
                        ✕
                    </button>
                </div>
                {children}
            </div>
        </div>
    );
}
