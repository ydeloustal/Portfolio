<?php

namespace App\Tests\Unit;

use App\Service\Html;
use App\Service\LetterService;
use PHPUnit\Framework\TestCase;

final class LetterRenderTest extends TestCase
{
    private function service(): LetterService
    {
        return (new \ReflectionClass(LetterService::class))->newInstanceWithoutConstructor();
    }

    public function testReplacesVariablesAndEscapesValues(): void
    {
        $html = $this->service()->render('<p>{{ entreprise }} — {{poste}} {{inconnue}}</p>', ['entreprise' => 'A&B <script>', 'poste' => 'Dev']);
        self::assertSame('<p>A&amp;B &lt;script&gt; — Dev {{inconnue}}</p>', $html);
    }

    public function testSanitizerKeepsFormattingOnly(): void
    {
        $clean = Html::clean('<p onclick="x()">Bonjour <strong>toi</strong><script>alert(1)</script><a href="javascript:x">lien</a></p>');
        self::assertStringNotContainsString('script', $clean);
        self::assertStringNotContainsString('onclick', $clean);
        self::assertStringNotContainsString('href', $clean);
        self::assertStringContainsString('<strong>toi</strong>', $clean);
    }
}
