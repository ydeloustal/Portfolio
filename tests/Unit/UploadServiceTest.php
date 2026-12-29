<?php

namespace App\Tests\Unit;

use App\Exception\ValidationFailed;
use App\Service\ImageVariants;
use App\Service\UploadService;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UploadServiceTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/pf-upload-'.bin2hex(random_bytes(4));
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->dir.'/*') ?: []);
        if (is_dir($this->dir)) {
            rmdir($this->dir);
        }
    }

    public function testImageIsRenamedAndTypedFromItsContent(): void
    {
        $path = (new UploadService($this->dir, new ImageVariants($this->dir)))->storeBytes(self::png(4, 4), '../../Ma Capture.php', 'image');
        self::assertMatchesRegularExpression('#^/uploads/ma-capture-[0-9a-f]{8}\.png$#', $path);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function refused(): iterable
    {
        yield 'SVG (peut contenir du script)' => ['<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>', 'image', 'Format refusé'];
        yield 'HTML nommé .pdf' => ['<html><script>alert(1)</script></html>', 'pdf', 'Format refusé'];
        yield 'type inconnu' => ['x', 'zip', 'inconnu'];
        yield 'trop lourd' => ['%PDF-1.4'.str_repeat("\n0", 1_000_000), 'pdf', 'trop lourd'];
        // Quelques octets, mais des centaines de mégaoctets une fois décodée
        yield 'trop de pixels' => [self::png(12000, 12000), 'image', 'trop grande'];
    }

    #[DataProvider('refused')]
    public function testRefusedFiles(string $bytes, string $kind, string $message): void
    {
        try {
            (new UploadService($this->dir, new ImageVariants($this->dir)))->storeBytes($bytes, 'fichier.png', $kind);
            self::fail('Le fichier aurait dû être refusé.');
        } catch (ValidationFailed $e) {
            self::assertStringContainsString($message, implode(' ', $e->errors));
        }
        self::assertSame([], glob($this->dir.'/*') ?: []);
    }

    /** PNG réduit à son en-tête : seules ses dimensions sont lues, rien n'est décodé. */
    private static function png(int $w, int $h): string
    {
        $chunk = static fn (string $type, string $data) => pack('N', \strlen($data)).$type.$data.pack('N', crc32($type.$data));

        return "\x89PNG\r\n\x1a\n".$chunk('IHDR', pack('NNCCCCC', $w, $h, 8, 2, 0, 0, 0)).$chunk('IDAT', (string) gzcompress('')).$chunk('IEND', '');
    }
}
