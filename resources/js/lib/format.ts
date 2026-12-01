const formatters = new Map<string, Intl.NumberFormat>();

/** Format a decimal string from the API as currency. Never does arithmetic on money. */
export function formatMoney(amount: string | number | null | undefined, currency = 'NGN'): string {
    if (amount === null || amount === undefined || amount === '') return '—';
    if (!formatters.has(currency)) {
        formatters.set(currency, new Intl.NumberFormat('en-NG', { style: 'currency', currency, maximumFractionDigits: 0 }));
    }
    return formatters.get(currency)!.format(Number(amount));
}

export function humanize(value: string): string {
    return value
        .toLowerCase()
        .split('_')
        .map((w) => w.charAt(0).toUpperCase() + w.slice(1))
        .join(' ');
}
