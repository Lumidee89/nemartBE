<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Public URL for a file on the media disk.
 *
 * Files on the built-in `media` disk live in public/media, so their URL is built
 * from the address the site was actually opened with (scheme, host and port),
 * not from APP_URL. That keeps images working on any port, on the Android
 * emulator (10.0.2.2) and behind a domain, even if APP_URL is out of date.
 * Outside a web request (queued emails) url() falls back to APP_URL.
 * Other disks (e.g. S3) use their own configured URL.
 */
class MediaUrl
{
    public static function for(?string $path): ?string
    {
        if ($path === null || $path === '') {
            return null;
        }
        if (Str::startsWith($path, ['http://', 'https://', '/'])) {
            return $path;
        }

        $disk = config('filesystems.media_disk', 'media');

        return $disk === 'media'
            ? url('media/'.ltrim($path, '/'))
            : Storage::disk($disk)->url($path);
    }
}
