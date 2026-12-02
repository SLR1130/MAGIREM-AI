<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ProfilePictureService
{
    private const MAX_BYTES = 5 * 1024 * 1024;
    private const MAX_PIXELS = 12_000_000;
    private const MAX_EDGE = 1600;

    public function store(UploadedFile $file, User $user): string
    {
        if (! extension_loaded('gd') || ! $file->isValid() || $file->getSize() > self::MAX_BYTES) {
            throw ValidationException::withMessages([
                'profile_picture' => 'Choose a valid JPEG, PNG, or WebP image up to 5 MB.',
            ]);
        }

        $details = @getimagesize($file->getRealPath());
        $type = is_array($details) ? ($details[2] ?? null) : null;
        $formats = [
            IMAGETYPE_JPEG => ['extension' => 'jpg', 'mime' => 'image/jpeg'],
            IMAGETYPE_PNG => ['extension' => 'png', 'mime' => 'image/png'],
            IMAGETYPE_WEBP => ['extension' => 'webp', 'mime' => 'image/webp'],
        ];

        if (! is_array($details) || ! isset($formats[$type]) || ($details['mime'] ?? null) !== $formats[$type]['mime']) {
            throw ValidationException::withMessages([
                'profile_picture' => 'The selected file is not a supported JPEG, PNG, or WebP image.',
            ]);
        }

        [$width, $height] = [(int) $details[0], (int) $details[1]];
        if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000 || ($width * $height) > self::MAX_PIXELS) {
            throw ValidationException::withMessages([
                'profile_picture' => 'The image dimensions are too large. Choose a smaller image.',
            ]);
        }

        $decoder = match ($type) {
            IMAGETYPE_JPEG => 'imagecreatefromjpeg',
            IMAGETYPE_PNG => 'imagecreatefrompng',
            IMAGETYPE_WEBP => 'imagecreatefromwebp',
        };
        if (! function_exists($decoder)) {
            throw ValidationException::withMessages([
                'profile_picture' => 'This image format is temporarily unavailable. Try JPEG or PNG instead.',
            ]);
        }

        $source = @$decoder($file->getRealPath());
        if ($source === false) {
            throw ValidationException::withMessages([
                'profile_picture' => 'The selected image could not be opened. Choose another image.',
            ]);
        }

        $rotated = null;
        if ($type === IMAGETYPE_JPEG && function_exists('exif_read_data')) {
            $metadata = @exif_read_data($file->getRealPath(), 'IFD0', true);
            $orientation = (int) ($metadata['IFD0']['Orientation'] ?? 1);
            $rotation = match ($orientation) {
                3 => 180,
                6 => -90,
                8 => 90,
                default => null,
            };
            if ($rotation !== null) {
                $rotated = @imagerotate($source, $rotation, 0);
                if ($rotated !== false) {
                    imagedestroy($source);
                    $source = $rotated;
                    $width = imagesx($source);
                    $height = imagesy($source);
                }
            }
        }

        $scale = min(1, self::MAX_EDGE / max($width, $height));
        $targetWidth = max(1, (int) round($width * $scale));
        $targetHeight = max(1, (int) round($height * $scale));
        $target = imagecreatetruecolor($targetWidth, $targetHeight);
        if ($target === false) {
            imagedestroy($source);
            throw new \RuntimeException('Unable to prepare the profile image.');
        }

        if ($type !== IMAGETYPE_JPEG) {
            imagealphablending($target, false);
            imagesavealpha($target, true);
            $transparent = imagecolorallocatealpha($target, 0, 0, 0, 127);
            imagefill($target, 0, 0, $transparent);
        }

        imagecopyresampled($target, $source, 0, 0, 0, 0, $targetWidth, $targetHeight, $width, $height);
        imagedestroy($source);

        ob_start();
        $encoded = match ($type) {
            IMAGETYPE_JPEG => imagejpeg($target, null, 88),
            IMAGETYPE_PNG => imagepng($target, null, 6),
            IMAGETYPE_WEBP => imagewebp($target, null, 86),
        };
        $contents = ob_get_clean();
        imagedestroy($target);

        if (! $encoded || ! is_string($contents) || $contents === '') {
            throw new \RuntimeException('Unable to encode the profile image.');
        }

        $path = 'profile-pictures/'.$user->getKey().'/'.Str::uuid().'.'.$formats[$type]['extension'];
        if (! Storage::disk('local')->put($path, $contents)) {
            throw new \RuntimeException('Unable to save the profile image.');
        }

        return $path;
    }

    public function delete(User $user, ?string $path): void
    {
        if (! $path) {
            return;
        }

        $privatePattern = '#\Aprofile-pictures/'.preg_quote((string) $user->getKey(), '#').'/[0-9a-f-]{36}\.(?:jpg|png|webp)\z#i';
        if (preg_match($privatePattern, $path) === 1) {
            Storage::disk('local')->delete($path);

            return;
        }

        $legacyPattern = '#\Auploads/profiles/profile_'.preg_quote((string) $user->getKey(), '#').'_[A-Za-z0-9]{16}\.(?:jpe?g|png|webp)\z#i';
        if (preg_match($legacyPattern, $path) !== 1) {
            return;
        }

        $directory = realpath(public_path('uploads/profiles'));
        $legacyFile = realpath(public_path($path));
        if ($directory !== false && $legacyFile !== false && dirname($legacyFile) === $directory && is_file($legacyFile)) {
            @unlink($legacyFile);
        }
    }
}
