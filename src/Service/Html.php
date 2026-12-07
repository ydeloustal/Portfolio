<?php

namespace App\Service;

use Symfony\Component\HtmlSanitizer\HtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/** Nettoyage du HTML des lettres : seules les balises de mise en forme simples sont gardées. */
final class Html
{
    public static function clean(string $html): string
    {
        $config = (new HtmlSanitizerConfig())
            ->allowElement('p')->allowElement('br')->allowElement('strong')->allowElement('em')->allowElement('u')->allowElement('s')
            ->allowElement('ul')->allowElement('ol')->allowElement('li');

        return (new HtmlSanitizer($config))->sanitize($html);
    }
}
