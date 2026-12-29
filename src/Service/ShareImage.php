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
        $sources = array_filter([$p->image, ...array_column($p->screens ?? [], 'src')], fn (?string $s) => null !== $s && is_file($this->uploadDir.'/'.basename($s)));
        if (!$sources || !\function_exists('imagejpeg')) {
            return null;
        }
        $to = \sprintf('%s/v/partage-%s-%s.jpg', $this->uploadDir, $p->slug, substr(hash('sha256', implode('|', $sources).$p->color), 0, 10));
        if (is_file($to)) {
            return $to;
        }
        $shots = array_filter(array_map(fn (string $s) => @imagecreatefromstring((string) file_get_contents($this->uploadDir.'/'.basename($s))), \array_slice($sources, 0, 4)));
        if (!$shots) {
            return null;
        }
        $canvas = imagecreatetruecolor(self::W, self::H);
        // GD lit une couleur comme un entier 0xRRVVBB.
        imagefill($canvas, 0, 0, (int) hexdec(substr(Palette::of($p->color)['light']['surface'], 1)));
        $wide = array_values(array_filter($shots, static fn (\GdImage $i) => imagesx($i) >= imagesy($i)));
        $tall = array_values(array_filter($shots, static fn (\GdImage $i) => imagesx($i) < imagesy($i)));
        // Même composition que l'accueil : la capture large sort du cadre, le téléphone passe devant.
        if ('mobile' === $p->kind && $tall) {
            foreach (\array_slice($tall, 0, 3) as $i => $img) {
                $this->place($canvas, $img, 130 + 330 * $i, 60 + 40 * $i, 290);
            }
        } else {
            if ($wide) {
                $this->place($canvas, $wide[0], 90, 70, 1080);
            }
            if ($tall) {
                $this->place($canvas, $tall[0], $wide ? 60 : 455, $wide ? 190 : 50, $wide ? 230 : 290);
            }
        }
        if (!is_dir(\dirname($to))) {
            mkdir(\dirname($to), 0775, true);
        }
        imagejpeg($canvas, $to.'.tmp', 84);
        rename($to.'.tmp', $to);

        return $to;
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
