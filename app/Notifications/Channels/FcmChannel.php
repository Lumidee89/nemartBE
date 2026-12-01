<?php

namespace App\Notifications\Channels;

use App\Models\DeviceToken;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Firebase Cloud Messaging (HTTP v1) push channel. Inactive until
 * FCM_PROJECT_ID and FCM_CREDENTIALS (service-account JSON path) are set.
 */
class FcmChannel
{
    public static function configured(): bool
    {
        $path = (string) config('services.fcm.credentials');

        return config('services.fcm.project_id') && $path !== '' && is_readable($path);
    }

    public function send(object $notifiable, Notification $notification): void
    {
        if (! self::configured() || ! method_exists($notification, 'toPush') || ! method_exists($notifiable, 'deviceTokens')) {
            return;
        }

        $tokens = $notifiable->deviceTokens()->pluck('token');
        if ($tokens->isEmpty()) {
            return;
        }

        $push = $notification->toPush($notifiable);
        $accessToken = $this->accessToken();
        $url = 'https://fcm.googleapis.com/v1/projects/'.config('services.fcm.project_id').'/messages:send';

        foreach ($tokens as $token) {
            $res = Http::withToken($accessToken)->timeout(10)->post($url, ['message' => [
                'token' => $token,
                'notification' => ['title' => $push['title'], 'body' => $push['body']],
                'data' => array_map('strval', $push['data'] ?? []),
                'android' => ['priority' => 'high'],
            ]]);

            if ($res->status() === 404 || str_contains((string) $res->body(), 'UNREGISTERED')) {
                DeviceToken::query()->where('token', $token)->delete(); // app uninstalled / token rotated
            } elseif ($res->failed()) {
                Log::warning('FCM push failed', ['status' => $res->status(), 'body' => $res->json()]);
            }
        }
    }

    /** OAuth2 access token from the service account, cached for 50 minutes. */
    private function accessToken(): string
    {
        return Cache::remember('fcm.access_token', 3000, function () {
            $sa = json_decode((string) file_get_contents(config('services.fcm.credentials')), true);
            $now = time();
            $b64 = fn (string $s) => rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
            $header = $b64(json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
            $claims = $b64(json_encode([
                'iss' => $sa['client_email'],
                'scope' => 'https://www.googleapis.com/auth/firebase.messaging',
                'aud' => 'https://oauth2.googleapis.com/token',
                'iat' => $now,
                'exp' => $now + 3600,
            ]));
            openssl_sign("{$header}.{$claims}", $signature, $sa['private_key'], 'sha256WithRSAEncryption');

            return Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                'assertion' => "{$header}.{$claims}.".$b64($signature),
            ])->throw()->json('access_token');
        });
    }
}
