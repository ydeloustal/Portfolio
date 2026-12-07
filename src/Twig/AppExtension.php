<?php

namespace App\Twig;

use Twig\Attribute\AsTwigFilter;

final class AppExtension
{
    private const LANG_CLASSES = [
        'vue' => 'l-vue', 'php' => 'l-php', 'javascript' => 'l-js', 'js' => 'l-js', 'typescript' => 'l-ts',
        'python' => 'l-py', 'twig' => 'l-twig', 'html' => 'l-html', 'css' => 'l-css', 'react native' => 'l-rn',
        'react' => 'l-rn', 'c#' => 'l-cs', 'json' => 'l-json',
    ];

    /** Classe CSS de la pastille de couleur d'un langage. */
    #[AsTwigFilter('lang_class')]
    public function langClass(string $lang): string
    {
        return self::LANG_CLASSES[mb_strtolower(trim($lang))] ?? 'l-other';
    }
}
