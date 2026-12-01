<?php

namespace App\Services\Media;

use App\Exceptions\BusinessRuleException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Safely stores uploaded product images on the public media disk.
 *
 * Every upload is decoded and re-encoded with GD, which:
 *  - proves the file really is an image (not just an image extension),
 *  - strips EXIF/metadata and any appended payload (polyglot files),
 *  - normalises size so the storefront never serves huge originals.
 * Files get random names, so user input never reaches the filesystem path.
 */
class ImageProcessor
{
    public const MAX_EDGE = 1600;

    public const ALLOWED_MIME = ['image/jpeg', 'image/png', 'image/webp'];

    /**
     * @return array{path: string, width: int, height: int, mime: string, bytes: int}
     */
    public function storeProductImage(UploadedFile $file, string $directory = 'products'): array
    {
        $mime = (string) $file->getMimeType(); // finfo — sniffs content, not the client's claim
        if (! in_array($mime, self::ALLOWED_MIME, true)) {
            throw new BusinessRuleException('Only JPEG, PNG or WebP images are allowed.');
        }

        $info = @getimagesize($file->getRealPath());
        if ($info === false || $info[0] < 1 || $info[1] < 1) {
            throw new BusinessRuleException('The uploaded file is not a valid image.');
        }

        [$width, $height] = $info;
        if ($width * $height > 40_000_000) {
            throw new BusinessRuleException('Image dimensions are too large.');
        }

        $source = @imagecreatefromstring((string) file_get_contents($file->getRealPath()));
        if ($source === false) {
            throw new BusinessRuleException('The image could not be processed.');
        }

        [$image, $newWidth, $newHeight] = $this->resize($source, $width, $height);
        [$binary, $extension, $outMime] = $this->encode($image, $mime);
        imagedestroy($image);

        $path = trim($directory, '/').'/'.now()->format('Y/m').'/'.Str::uuid().'.'.$extension;
        Storage::disk($this->disk())->put($path, $binary, ['visibility' => 'public']);

        return ['path' => $path, 'width' => $newWidth, 'height' => $newHeight, 'mime' => $outMime, 'bytes' => strlen($binary)];
    }

    public function delete(string $path): void
    {
        // Only ever delete inside the media disk; reject traversal attempts.
        if ($path === '' || str_contains($path, '..') || str_starts_with($path, '/') || str_contains($path, '://')) {
            return;
        }
        Storage::disk($this->disk())->delete($path);
    }

    public function disk(): string
    {
        return config('filesystems.media_disk', 'media');
    }

    /** @return array{0: \GdImage, 1: int, 2: int} */
    private function resize(\GdImage $source, int $width, int $height): array
    {
        $scale = min(1, self::MAX_EDGE / max($width, $height));
        $newWidth = max(1, (int) round($width * $scale));
        $newHeight = max(1, (int) round($height * $scale));

        $canvas = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($canvas, false);
        imagesavealpha($canvas, true);
        imagefill($canvas, 0, 0, imagecolorallocatealpha($canvas, 255, 255, 255, 127));
        imagecopyresampled($canvas, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);
        imagedestroy($source);

        return [$canvas, $newWidth, $newHeight];
    }

    /** @return array{0: string, 1: string, 2: string} binary, extension, mime */
    private function encode(\GdImage $image, string $sourceMime): array
    {
        ob_start();
        if (function_exists('imagewebp')) {
            imagewebp($image, null, 85);
            $result = [ob_get_clean(), 'webp', 'image/webp'];
        } elseif ($sourceMime === 'image/png') {
            imagepng($image, null, 7); // keep transparency (product cut-outs)
            $result = [ob_get_clean(), 'png', 'image/png'];
        } else {
            $flat = imagecreatetruecolor(imagesx($image), imagesy($image));
            imagefill($flat, 0, 0, imagecolorallocate($flat, 255, 255, 255));
            imagecopy($flat, $image, 0, 0, 0, 0, imagesx($image), imagesy($image));
            imagejpeg($flat, null, 85);
            imagedestroy($flat);
            $result = [ob_get_clean(), 'jpg', 'image/jpeg'];
        }

        if (! is_string($result[0]) || $result[0] === '') {
            throw new BusinessRuleException('The image could not be encoded.');
        }

        return $result;
    }
}
