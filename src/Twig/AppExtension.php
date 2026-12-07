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

    private const TECH_LABELS = [
        'html' => 'HTML', 'css' => 'CSS', 'scss' => 'SCSS', 'javascript' => 'JavaScript', 'typescript' => 'TypeScript',
        'vuejs' => 'Vue.js', 'react' => 'React', 'php' => 'PHP', 'symfony' => 'Symfony', 'api-platform' => 'API Platform',
        'nodejs' => 'Node.js', 'python' => 'Python', 'rest-api' => 'API REST', 'react-native' => 'React Native',
        'sql' => 'SQL', 'mongodb' => 'MongoDB', 'git' => 'Git', 'github' => 'GitHub', 'docker' => 'Docker', 'unity' => 'Unity',
    ];

    /** Nom lisible d'une compétence enregistrée sous forme d'identifiant (« vuejs » → « Vue.js »). */
    #[AsTwigFilter('tech_label')]
    public function techLabel(string $name): string
    {
        return self::TECH_LABELS[mb_strtolower(trim($name))] ?? $name;
    }

    /** Classe CSS de la pastille de couleur d'un langage. */
    #[AsTwigFilter('lang_class')]
    public function langClass(string $lang): string
    {
        return self::LANG_CLASSES[mb_strtolower(trim($lang))] ?? 'l-other';
    }
}
