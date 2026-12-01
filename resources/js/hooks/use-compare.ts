import { useCallback, useEffect, useState } from 'react';

const KEY = 'nemart.compare';
const MAX = 4;
const EVENT = 'nemart:compare';

function read(): string[] {
    try {
        const raw = window.localStorage.getItem(KEY);
        const parsed = raw ? JSON.parse(raw) : [];
        return Array.isArray(parsed) ? parsed.filter((v) => typeof v === 'string').slice(0, MAX) : [];
    } catch {
        return [];
    }
}

function write(ids: string[]) {
    try {
        window.localStorage.setItem(KEY, JSON.stringify(ids));
    } catch {
        /* storage unavailable — compare list just won't persist */
    }
    window.dispatchEvent(new Event(EVENT));
}

/** Product comparison list (max 4), persisted per browser. */
export function useCompare() {
    const [ids, setIds] = useState<string[]>([]);

    useEffect(() => {
        const sync = () => setIds(read());
        sync();
        window.addEventListener(EVENT, sync);
        window.addEventListener('storage', sync);
        return () => {
            window.removeEventListener(EVENT, sync);
            window.removeEventListener('storage', sync);
        };
    }, []);

    const toggle = useCallback((id: string) => {
        const current = read();
        write(current.includes(id) ? current.filter((x) => x !== id) : [...current, id].slice(-MAX));
    }, []);

    const clear = useCallback(() => write([]), []);

    return { ids, has: (id: string) => ids.includes(id), toggle, clear, max: MAX };
}
