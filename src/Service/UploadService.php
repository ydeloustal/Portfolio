<?php

namespace App\Service;

use App\Exception\ValidationFailed;
use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\String\Slugger\AsciiSlugger;

/** Envoi de fichiers : types et tailles limités, noms régénérés. */
final class UploadService
{
    private const RULES = [
        'image' => ['mimes' => ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp', 'image/gif' => 'gif'], 'max' => 2_000_000],
        'pdf' => ['mimes' => ['application/pdf' => 'pdf'], 'max' => 2_000_000],
    ];

    /** Au-delà, décoder l'image dépasserait la mémoire de PHP sur le serveur (4 octets par pixel). */
    private const MAX_PIXELS = 12_000_000;

    public function __construct(private readonly string $uploadDir, private readonly ImageVariants $variants)
    {
    }

    /** @return string chemin public, ex. /uploads/projets-ab12cd.png */
    public function store(UploadedFile $file, string $kind): string
    {
        if (!$file->isValid()) {
            throw new ValidationFailed(['file' => 'Envoi échoué : '.$file->getErrorMessage()]);
        }
        $name = $this->name($file->getClientOriginalName(), (string) $file->getMimeType(), (int) $file->getSize(), $kind);
        $this->checkPixels($kind, @getimagesize($file->getPathname()));
        $file->move($this->uploadDir, $name);
        $this->variants->generate('/uploads/'.$name);

        return '/uploads/'.$name;
    }

    /**
     * Enregistre un fichier reçu en mémoire (outil MCP). Mêmes règles que l'envoi depuis l'admin :
     * le type est lu dans le contenu, jamais déduit du nom.
     */
    public function storeBytes(string $bytes, string $filename, string $kind): string
    {
        $mime = (string) (new \finfo(\FILEINFO_MIME_TYPE))->buffer($bytes);
        $name = $this->name($filename, $mime, \strlen($bytes), $kind);
        $this->checkPixels($kind, @getimagesizefromstring($bytes));
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }
        file_put_contents($this->uploadDir.'/'.$name, $bytes);
        $this->variants->generate('/uploads/'.$name);

        return '/uploads/'.$name;
    }

    private function name(string $original, string $mime, int $size, string $kind): string
    {
        $rule = self::RULES[$kind] ?? throw new ValidationFailed(['kind' => 'Type de fichier inconnu.']);
        $ext = $rule['mimes'][$mime] ?? throw new ValidationFailed(['file' => 'Format refusé ('.$mime.').']);
        if ($size > $rule['max']) {
            throw new ValidationFailed(['file' => \sprintf('Fichier trop lourd (max %d Mo).', $rule['max'] / 1_000_000)]);
        }
        $base = (new AsciiSlugger())->slug(pathinfo($original, \PATHINFO_FILENAME))->lower()->truncate(40)->toString() ?: 'fichier';

        return $base.'-'.bin2hex(random_bytes(4)).'.'.$ext;
    }

    /** @param array<int|string, mixed>|false $size */
    private function checkPixels(string $kind, array|false $size): void
    {
        if ('image' !== $kind) {
            return;
        }
        if (false === $size) {
            throw new ValidationFailed(['file' => 'Image illisible.']);
        }
        if ($size[0] * $size[1] > self::MAX_PIXELS) {
            throw new ValidationFailed(['file' => \sprintf('Image trop grande (%d × %d). Maximum : 12 millions de pixels.', $size[0], $size[1])]);
        }
    }

    /** Copie un fichier local (import) dans le dossier public. */
    public function storeLocal(string $path, ?string $name = null): string
    {
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }
        $name ??= basename($path);
        copy($path, $this->uploadDir.'/'.$name);
        $this->variants->generate('/uploads/'.$name);

        return '/uploads/'.$name;
    }
}
