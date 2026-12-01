<?php

namespace App\Http\Middleware;

use App\Models\IdempotencyKey;
use Closure;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Idempotency for money-moving requests (checkout, pay, accept quotation, refund).
 *
 * Clients send an `Idempotency-Key` header (web forms send an `idempotency_key`
 * field). The first request with a key runs normally and its successful response
 * is stored for 24 hours. A retry with the same key, e.g. after a timeout or a
 * double tap, gets that same response back instead of running again. While the
 * first request is still running, a concurrent retry gets 409.
 *
 * Failed attempts (validation errors, business-rule errors, 5xx) are not stored,
 * so the customer can correct the problem and try again. Server-side guards
 * (cart lock, payment reuse, refund accounting) protect requests without a key.
 */
class EnsureIdempotency
{
    /** Set by a controller once a side effect is committed: always store the response. */
    public const COMMITTED = 'idempotency.committed';

    private const STORED_HEADERS = ['content-type', 'location', 'x-inertia', 'x-inertia-location', 'vary'];

    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key') ?? $request->input('idempotency_key');
        $user = $request->user();

        if (! is_string($key) || $key === '' || ! $user) {
            return $next($request);
        }
        if (! preg_match('/^[A-Za-z0-9_-]{8,100}$/', $key)) {
            abort(422, 'Invalid Idempotency-Key: use 8 to 100 letters, digits, dashes or underscores.');
        }

        $route = (string) ($request->route()?->getName() ?? $request->path());
        $hash = $this->fingerprint($request);

        try {
            $record = IdempotencyKey::create(['user_id' => $user->id, 'key' => $key, 'route' => $route, 'request_hash' => $hash]);
        } catch (UniqueConstraintViolationException) {
            return $this->existing($user->id, $key, $route, $hash);
        }

        try {
            $response = $next($request);
        } catch (\Throwable $e) {
            $record->delete();
            throw $e;
        }

        if ($this->succeeded($request, $response)) {
            $record->forceFill([
                'response_status' => $response->getStatusCode(),
                'response_headers' => collect(self::STORED_HEADERS)
                    ->mapWithKeys(fn ($h) => [$h => $response->headers->get($h)])->filter()->all(),
                'response_body' => (string) $response->getContent(),
                'completed_at' => now(),
            ])->save();
        } else {
            $record->delete(); // let the customer fix the problem and retry with the same key
        }

        return $response;
    }

    private function existing(string $userId, string $key, string $route, string $hash): Response
    {
        $record = IdempotencyKey::query()->where('user_id', $userId)->where('key', $key)->first();

        if (! $record || $record->completed_at === null) {
            // In flight (or just released after a failure): ask the client to retry shortly.
            abort(409, 'This request is already being processed. Please wait a moment.');
        }
        if ($record->route !== $route || ! hash_equals($record->request_hash, $hash)) {
            abort(422, 'This Idempotency-Key was already used for a different request.');
        }

        $response = new Response($record->response_body ?? '', $record->response_status ?? 200, $record->response_headers ?? []);
        $response->headers->set('Idempotent-Replayed', 'true');

        return $response;
    }

    private function succeeded(Request $request, Response $response): bool
    {
        if ($request->attributes->get(self::COMMITTED) === true && $response->getStatusCode() < 500) {
            return true;
        }

        $status = $response->getStatusCode();
        // Inertia's external redirect (Inertia::location) is a 409 carrying X-Inertia-Location.
        $ok = $status < 400 || ($status === 409 && $response->headers->has('X-Inertia-Location'));

        // Web forms report validation and business errors as a redirect back with flashed errors.
        if ($ok && $request->hasSession() && ($request->session()->has('errors') || $request->session()->has('error'))) {
            return false;
        }

        return $ok;
    }

    private function fingerprint(Request $request): string
    {
        $payload = $request->except('idempotency_key');
        $this->sortRecursive($payload);

        return hash('sha256', $request->method().'|'.$request->path().'|'.json_encode($payload));
    }

    private function sortRecursive(array &$data): void
    {
        ksort($data);
        foreach ($data as &$value) {
            if (is_array($value)) {
                $this->sortRecursive($value);
            }
        }
    }
}
