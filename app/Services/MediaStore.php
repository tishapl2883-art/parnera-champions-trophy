<?php

namespace App\Services;

use App\Models\MediaFile;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/** Stores uploaded images in the database (with GD compression) and falls back to local disk for legacy files. */
class MediaStore
{
    public static function put(UploadedFile $file, string $folder, int $maxDim = 900): string
    {
        [$bytes, $mime, $ext] = self::compress($file, $maxDim);
        $path = trim($folder, '/').'/'.Str::random(32).'.'.$ext;

        MediaFile::create([
            'path' => $path,
            'mime' => $mime,
            'data' => base64_encode($bytes),
        ]);

        return $path;
    }

    public static function url(?string $path, string $fallback = 'images/player.svg'): string
    {
        if (! $path) {
            return asset($fallback);
        }
        if (str_starts_with($path, 'images/')) {
            return asset($path);
        }

        return route('media.show', ['path' => $path]);
    }

    public static function response(string $path, string $disk = 'public', ?string $fallbackPublicFile = null)
    {
        $media = MediaFile::where('path', $path)->first();
        if ($media) {
            return response(base64_decode($media->data), 200, [
                'Content-Type' => $media->mime,
                'Cache-Control' => $disk === 'local' ? 'private, max-age=3600' : 'public, max-age=86400',
            ]);
        }

        if (Storage::disk($disk)->exists($path)) {
            return Storage::disk($disk)->response($path);
        }

        if ($fallbackPublicFile && is_file(public_path($fallbackPublicFile))) {
            $headers = ['Cache-Control' => 'no-store'];
            if (str_ends_with($fallbackPublicFile, '.svg')) {
                $headers['Content-Type'] = 'image/svg+xml';
            }

            return response()->file(public_path($fallbackPublicFile), $headers);
        }

        abort(404);
    }

    public static function delete(?string $path, string $disk = 'public'): void
    {
        if (! $path) {
            return;
        }
        MediaFile::where('path', $path)->delete();
        Storage::disk($disk)->delete($path);
    }

    /** Resize large images with GD so database storage stays fast and compact. */
    private static function compress(UploadedFile $file, int $maxDim): array
    {
        $raw = (string) file_get_contents($file->getRealPath());
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $mime = $file->getMimeType() ?: 'image/jpeg';

        if (! function_exists('imagecreatefromstring')) {
            return [$raw, $mime, $ext];
        }

        $img = @imagecreatefromstring($raw);
        if (! $img) {
            return [$raw, $mime, $ext];
        }

        $img = self::fixOrientation($img, $file->getRealPath(), $mime);
        $w = imagesx($img);
        $h = imagesy($img);

        $needsResize = $w > $maxDim || $h > $maxDim;
        if ($needsResize) {
            $scale = min($maxDim / $w, $maxDim / $h);
            $nw = max(1, (int) round($w * $scale));
            $nh = max(1, (int) round($h * $scale));
            $dst = imagecreatetruecolor($nw, $nh);
            if ($mime === 'image/png' || $mime === 'image/webp') {
                imagealphablending($dst, false);
                imagesavealpha($dst, true);
            }
            imagecopyresampled($dst, $img, 0, 0, 0, 0, $nw, $nh, $w, $h);
            imagedestroy($img);
            $img = $dst;
        } elseif (strlen($raw) <= 180_000) {
            imagedestroy($img);

            return [$raw, $mime, $ext];
        }

        ob_start();
        if ($mime === 'image/png') {
            imagesavealpha($img, true);
            imagepng($img, null, 6);
            $outExt = 'png';
            $outMime = 'image/png';
        } else {
            imagejpeg($img, null, 82);
            $outExt = 'jpg';
            $outMime = 'image/jpeg';
        }
        $bytes = (string) ob_get_clean();
        imagedestroy($img);

        return $bytes !== '' ? [$bytes, $outMime, $outExt] : [$raw, $mime, $ext];
    }

    private static function fixOrientation(\GdImage $img, string $path, string $mime): \GdImage
    {
        if ($mime !== 'image/jpeg' || ! function_exists('exif_read_data')) {
            return $img;
        }
        $exif = @exif_read_data($path);
        $orientation = (int) ($exif['Orientation'] ?? 1);
        $rotated = match ($orientation) {
            3 => imagerotate($img, 180, 0),
            6 => imagerotate($img, -90, 0),
            8 => imagerotate($img, 90, 0),
            default => null,
        };
        if ($rotated instanceof \GdImage) {
            imagedestroy($img);

            return $rotated;
        }

        return $img;
    }
}
