<?php

namespace App\Actions\Media;

use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Removes camera and location data (EXIF, XMP, IPTC) from a stored picture. Documents on the private disk are left as sent.
 * A JPEG that is already upright is cleaned without re-compressing it; a rotated one is turned upright and saved again.
 */
class StripImageMetadata
{
    public function __invoke(Media $media): void
    {
        $path = $media->getPath();

        if ($media->disk !== 'public' || ! is_file($path)) {
            return;
        }

        match ($media->mime_type) {
            'image/jpeg' => $this->jpeg($path),
            'image/png' => $this->reencode($path, 'png'),
            'image/webp' => $this->reencode($path, 'webp'),
            default => null,
        };

        clearstatcache(true, $path);
        $media->size = filesize($path);
        $media->saveQuietly();
    }

    private function jpeg(string $path): void
    {
        $orientation = function_exists('exif_read_data') ? (int) (@exif_read_data($path)['Orientation'] ?? 1) : 1;
        $angle = [3 => 180, 6 => -90, 8 => 90][$orientation] ?? 0;

        if ($angle !== 0 && ($image = @imagecreatefromjpeg($path))) {
            imagejpeg(imagerotate($image, $angle, 0), $path, 92);

            return;
        }

        $data = (string) file_get_contents($path);

        if (! str_starts_with($data, "\xFF\xD8")) {
            return;
        }

        $clean = "\xFF\xD8";
        $at = 2;

        // Walk the header segments; drop APP1 (EXIF, XMP), APP13 (IPTC) and comments. Everything from the scan data on is copied.
        while ($at + 4 <= strlen($data) && $data[$at] === "\xFF" && $data[$at + 1] !== "\xDA") {
            $length = unpack('n', substr($data, $at + 2, 2))[1];

            if (! in_array($data[$at + 1], ["\xE1", "\xED", "\xFE"], true)) {
                $clean .= substr($data, $at, $length + 2);
            }

            $at += $length + 2;
        }

        file_put_contents($path, $clean.substr($data, $at));
    }

    private function reencode(string $path, string $type): void
    {
        $image = @($type === 'png' ? imagecreatefrompng($path) : imagecreatefromwebp($path));

        if (! $image) {
            return;
        }

        imagealphablending($image, false);
        imagesavealpha($image, true);
        $type === 'png' ? imagepng($image, $path) : imagewebp($image, $path, 90);
    }
}
