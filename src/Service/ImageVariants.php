<?php

namespace App\Service;

/**
 * Tailles réduites des images envoyées, en WebP, dans uploads/v/.
 *
 * WebP et non AVIF : sur le serveur (1 Go de mémoire partagé), encoder un AVIF de 1280 px demande plus de 100 Mo
 * et une à deux secondes ; un WebP, une quinzaine de mégaoctets et un dixième de seconde.
 */
final class ImageVariants
{
    public const WIDTHS = [480, 800, 1280, 1920];
    private const QUALITY = 80;

    public function __construct(private readonly string $uploadDir)
    {
    }

    /** Crée les tailles manquantes d'une image. Renvoie le nombre de fichiers écrits. */
    public function generate(string $publicPath): int
    {
        $file = $this->file($publicPath);
        $size = null === $file ? false : @getimagesize($file);
        // GIF laissé tel quel : il peut être animé.
        if (null === $file || false === $size || \IMAGETYPE_GIF === $size[2] || !\function_exists('imagewebp')) {
            return 0;
        }
        $todo = array_filter($this->targets($file, $size[0]), static fn (string $to) => !is_file($to));
        if (!$todo) {
            return 0;
        }
        $src = @imagecreatefromstring((string) file_get_contents($file));
        if (!$src) {
            return 0;
        }
        if (!is_dir($this->uploadDir.'/v') && !@mkdir($this->uploadDir.'/v', 0775, true)) {
            return 0;
        }
        $done = 0;
        foreach ($todo as $w => $to) {
            $h = max(1, (int) round($size[1] * $w / $size[0]));
            $img = imagecreatetruecolor(max(1, $w), $h);
            imagealphablending($img, false);
            imagesavealpha($img, true);
            imagecopyresampled($img, $src, 0, 0, 0, 0, $w, $h, $size[0], $size[1]);
            // Écriture puis renommage : un visiteur ne lit jamais un fichier à moitié écrit.
            if (@imagewebp($img, $to.'.tmp', self::QUALITY) && rename($to.'.tmp', $to)) {
                ++$done;
            }
        }

        return $done;
    }

    /**
     * De quoi écrire une balise <img> : dimensions réelles et tailles disponibles.
     *
     * @return array{src: string, srcset: string, width: int, height: int}|null null si le fichier n'existe pas
     */
    public function describe(string $publicPath): ?array
    {
        $file = $this->file($publicPath);
        $size = null === $file ? false : @getimagesize($file);
        if (null === $file || false === $size) {
            return null;
        }
        $set = [];
        foreach ($this->targets($file, $size[0]) as $w => $to) {
            if (is_file($to)) {
                $set[$w] = '/uploads/v/'.basename($to);
            }
        }
        // L'original ne sert que s'il est déjà en WebP, ou si aucune taille n'a pu être créée.
        if (\IMAGETYPE_WEBP === $size[2] || !$set) {
            $set[$size[0]] = $publicPath;
        }
        ksort($set);

        return [
            'src' => $set[800] ?? end($set),
            'srcset' => \count($set) > 1 ? implode(', ', array_map(static fn (string $p, int $w) => "$p {$w}w", $set, array_keys($set))) : '',
            'width' => $size[0],
            'height' => $size[1],
        ];
    }

    /** @return array<int, string> largeur => fichier */
    private function targets(string $file, int $width): array
    {
        $widths = array_filter(self::WIDTHS, static fn (int $w) => $w < $width);
        if (!str_ends_with($file, '.webp')) {
            $widths[] = min($width, max(self::WIDTHS));
        }
        $out = [];
        foreach (array_unique($widths) as $w) {
            $out[$w] = $this->uploadDir.'/v/'.pathinfo($file, \PATHINFO_FILENAME).'-'.$w.'.webp';
        }

        return $out;
    }

    private function file(string $publicPath): ?string
    {
        if (!preg_match('#^/uploads/([A-Za-z0-9][A-Za-z0-9._-]*)$#', $publicPath, $m)) {
            return null;
        }
        $file = $this->uploadDir.'/'.$m[1];

        return is_file($file) ? $file : null;
    }
}
