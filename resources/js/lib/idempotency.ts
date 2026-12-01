import { useCallback, useState } from 'react';

function newKey(): string {
    if (typeof crypto !== 'undefined' && 'randomUUID' in crypto) return crypto.randomUUID();
    return `${Date.now().toString(36)}-${Math.random().toString(36).slice(2)}-${Math.random().toString(36).slice(2)}`;
}

/**
 * One idempotency key per money-moving attempt (checkout, pay, accept, refund).
 *
 * Send `key` with the request. If the connection drops, the next click reuses the
 * same key and the server replays the first result instead of acting twice. Call
 * `renew()` once the server has answered (success or a validation error) so the
 * next, deliberate attempt is treated as new.
 */
export function useIdempotencyKey() {
    const [key, setKey] = useState(newKey);
    const renew = useCallback(() => setKey(newKey()), []);
    return { key, renew };
}
