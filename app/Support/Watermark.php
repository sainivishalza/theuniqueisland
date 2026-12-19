<?php

namespace App\Support;

use setasign\Fpdi\Fpdi;

/** Writes who a document was shared with across every page of a copy. The original file is never changed. */
class Watermark
{
    /** Larger pictures would need more memory than the server can spare. */
    private const MAX_PIXELS = 30_000_000;

    /** @return array{body: string, type: string, extension: string}|null Null when the file cannot be marked, so it must not be sent. */
    public function stamp(string $path, string $mime, string $text): ?array
    {
        // The built-in fonts only know Latin letters.
        $text = (string) iconv('UTF-8', 'ISO-8859-1//TRANSLIT//IGNORE', $text);

        try {
            return match (true) {
                $mime === 'application/pdf' => $this->pdf($path, $text),
                str_starts_with($mime, 'image/') => $this->image($path, $text),
                default => null,
            };
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }

    private function pdf(string $path, string $text): array
    {
        $pdf = new Fpdi;
        $pdf->SetAutoPageBreak(false);

        foreach (range(1, $pdf->setSourceFile($path)) as $number) {
            $page = $pdf->importPage($number);
            $size = $pdf->getTemplateSize($page);
            $pdf->AddPage($size['orientation'], [$size['width'], $size['height']]);
            $pdf->useTemplate($page);
            $pdf->SetFont('Helvetica', 'B', max(8, min(18, $size['width'] * 1.6 / max(1, strlen($text)) * 2.83)));
            $pdf->SetTextColor(190, 60, 60);
            foreach ([0.04, 0.5, 0.95] as $at) {
                $pdf->SetXY(0, $size['height'] * $at);
                $pdf->Cell($size['width'], 6, $text, 0, 0, 'C');
            }
        }

        return ['body' => $pdf->Output('S'), 'type' => 'application/pdf', 'extension' => 'pdf'];
    }

    private function image(string $path, string $text): ?array
    {
        [$width, $height] = getimagesize($path) ?: [0, 0];
        if (! $width || $width * $height > self::MAX_PIXELS) {
            return null;
        }

        $picture = imagecreatefromstring((string) file_get_contents($path));
        imagepalettetotruecolor($picture);
        imagealphablending($picture, true);

        // Write the line once, small, on a see-through layer, then stretch it across the picture.
        $layer = imagecreatetruecolor(imagefontwidth(5) * strlen($text), imagefontheight(5));
        imagealphablending($layer, false);
        imagesavealpha($layer, true);
        imagefill($layer, 0, 0, imagecolorallocatealpha($layer, 0, 0, 0, 127));
        imagestring($layer, 5, 0, 0, $text, imagecolorallocatealpha($layer, 200, 40, 40, 55));

        $wide = (int) ($width * 0.9);
        $tall = max(1, (int) ($wide * imagesy($layer) / imagesx($layer)));
        foreach ([0.15, 0.5, 0.85] as $at) {
            imagecopyresampled($picture, $layer, (int) (($width - $wide) / 2), (int) ($height * $at - $tall / 2), 0, 0, $wide, $tall, imagesx($layer), imagesy($layer));
        }

        ob_start();
        imagejpeg($picture, null, 88);

        return ['body' => (string) ob_get_clean(), 'type' => 'image/jpeg', 'extension' => 'jpg'];
    }
}
