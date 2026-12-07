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

    public function __construct(private readonly string $uploadDir)
    {
    }

    /** @return string chemin public, ex. /uploads/projets-ab12cd.png */
    public function store(UploadedFile $file, string $kind): string
    {
        $rule = self::RULES[$kind] ?? throw new ValidationFailed(['kind' => 'Type de fichier inconnu.']);
        if (!$file->isValid()) {
            throw new ValidationFailed(['file' => 'Envoi échoué : '.$file->getErrorMessage()]);
        }
        $mime = (string) $file->getMimeType();
        $ext = $rule['mimes'][$mime] ?? throw new ValidationFailed(['file' => 'Format refusé ('.$mime.').']);
        if ($file->getSize() > $rule['max']) {
            throw new ValidationFailed(['file' => \sprintf('Fichier trop lourd (max %d Mo).', $rule['max'] / 1_000_000)]);
        }
        $base = (new AsciiSlugger())->slug(pathinfo($file->getClientOriginalName(), \PATHINFO_FILENAME))->lower()->truncate(40)->toString() ?: 'fichier';
        $name = $base.'-'.bin2hex(random_bytes(4)).'.'.$ext;
        $file->move($this->uploadDir, $name);

        return '/uploads/'.$name;
    }

    /** Copie un fichier local (import) dans le dossier public. */
    public function storeLocal(string $path, ?string $name = null): string
    {
        if (!is_dir($this->uploadDir)) {
            mkdir($this->uploadDir, 0775, true);
        }
        $name ??= basename($path);
        copy($path, $this->uploadDir.'/'.$name);

        return '/uploads/'.$name;
    }
}
