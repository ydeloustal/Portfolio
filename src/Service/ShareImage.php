<?php

namespace App\Service;

use App\Entity\Project;

/**
 * Image affichée quand on partage la page d'un projet (LinkedIn, Slack, messageries) : sa capture, posée sur
 * l'aplat de sa couleur, en JPEG 1200 × 630. Le nom du fichier change avec la capture ou la couleur.
 */
final class ShareImage
{
    private const W = 1200;
    private const H = 630;

    public function __construct(private readonly string $uploadDir)
    {
    }

    /** Chemin du fichier, ou null si le projet n'a pas de capture utilisable. */
    public function file(Project $p): ?string
    {
        $files = array_map(fn (string $s) => $this->uploadDir.'/'.basename($s), array_filter([$p->image, ...array_column($p->screens ?? [], 'src')]));
        $sources = array_values(array_filter($files, is_file(...)));
        if (!$sources || !\function_exists('imagejpeg')) {
            return null;
        }
        $to = \sprintf('%s/v/partage-%s-%s.jpg', $this->uploadDir, $p->slug, substr(hash('sha256', implode('|', $sources).$p->color), 0, 10));
        if (is_file($to)) {
            return $to;
        }
        $canvas = imagecreatetruecolor(self::W, self::H);
        // GD lit une couleur comme un entier 0xRRVVBB.
        imagefill($canvas, 0, 0, (int) hexdec(substr(Palette::of($p->color)['light']['surface'], 1)));
        // Même composition que l'accueil : la capture large sort du cadre, le téléphone passe devant.
        $wide = $tall = [];
        foreach ($sources as $src) {
            if ($size = @getimagesize($src)) {
                $size[0] >= $size[1] ? $wide[] = $src : $tall[] = $src;
            }
        }
        if ('mobile' === $p->kind && $tall) {
            $layout = array_map(static fn (string $src, int $i) => [$src, 130 + 330 * $i, 60 + 40 * $i, 290], \array_slice($tall, 0, 3), range(0, min(2, \count($tall) - 1)));
        } else {
            $layout = [...($wide ? [[$wide[0], 90, 70, 1080]] : []), ...($tall ? [$wide ? [$tall[0], 60, 190, 230] : [$tall[0], 455, 50, 290]] : [])];
        }
        $placed = 0;
        foreach ($layout as [$src, $x, $y, $w]) {
            // Une image à la fois : décodée, une capture de 12 millions de pixels occupe déjà une cinquantaine de mégaoctets.
            if ($img = @imagecreatefromstring((string) file_get_contents($src))) {
                $this->place($canvas, $img, $x, $y, $w);
                ++$placed;
            }
            unset($img);
        }
        if (0 === $placed) {
            return null;
        }
        if (!is_dir(\dirname($to)) && !@mkdir(\dirname($to), 0775, true)) {
            return null;
        }

        return @imagejpeg($canvas, $to.'.tmp', 84) && rename($to.'.tmp', $to) ? $to : null;
    }

    private function place(\GdImage $canvas, \GdImage $img, int $x, int $y, int $w): void
    {
        $h = (int) round(imagesy($img) * $w / imagesx($img));
        for ($i = 14; $i > 0; $i -= 2) {
            imagefilledrectangle($canvas, $x - $i, $y - $i + 8, $x + $w + $i, $y + $h + $i + 8, (int) imagecolorallocatealpha($canvas, 17, 17, 26, 122));
        }
        imagecopyresampled($canvas, $img, $x, $y, 0, 0, $w, $h, imagesx($img), imagesy($img));
    }
}
