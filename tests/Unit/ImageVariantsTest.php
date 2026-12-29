<?php

namespace App\Tests\Unit;

use App\Entity\Project;
use App\Service\ImageVariants;
use App\Service\ShareImage;
use PHPUnit\Framework\TestCase;

final class ImageVariantsTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir().'/pf-img-'.bin2hex(random_bytes(4));
        mkdir($this->dir);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), [...glob($this->dir.'/v/*') ?: [], ...glob($this->dir.'/*.*') ?: []]);
        @rmdir($this->dir.'/v');
        rmdir($this->dir);
    }

    private function make(string $name, int $w, int $h): string
    {
        $img = imagecreatetruecolor(max(1, $w), max(1, $h));
        str_ends_with($name, '.png') ? imagepng($img, $this->dir.'/'.$name) : imagewebp($img, $this->dir.'/'.$name);

        return '/uploads/'.$name;
    }

    public function testSmallerWebpSizesAreCreatedOnce(): void
    {
        $variants = new ImageVariants($this->dir);
        $path = $this->make('capture.png', 1300, 800);
        self::assertSame(4, $variants->generate($path), '480, 800, 1280 et la largeur d’origine, l’original étant un PNG');
        self::assertSame(0, $variants->generate($path), 'Rien à refaire');
        $img = $variants->describe($path);
        self::assertNotNull($img);
        self::assertSame([1300, 800], [$img['width'], $img['height']]);
        self::assertSame('/uploads/v/capture-800.webp', $img['src']);
        self::assertSame('/uploads/v/capture-480.webp 480w, /uploads/v/capture-800.webp 800w, /uploads/v/capture-1280.webp 1280w, /uploads/v/capture-1300.webp 1300w', $img['srcset']);
        self::assertSame([480, 295], \array_slice((array) getimagesize($this->dir.'/v/capture-480.webp'), 0, 2));
    }

    public function testOriginalIsServedWhileNoSizeExists(): void
    {
        $variants = new ImageVariants($this->dir);
        $img = $variants->describe($this->make('petit.webp', 300, 200));
        self::assertSame(['/uploads/petit.webp', ''], [$img['src'] ?? null, $img['srcset'] ?? null]);
        self::assertNull($variants->describe('/uploads/absent.webp'));
        self::assertNull($variants->describe('/uploads/../.env'));
    }

    public function testShareImageHasTheExpectedSizeAndFollowsTheColor(): void
    {
        $p = new Project();
        [$p->slug, $p->color, $p->image] = ['essai', '#c2185b', $this->make('large.webp', 1280, 800)];
        $share = new ShareImage($this->dir);
        $file = (string) $share->file($p);
        self::assertSame([1200, 630, \IMAGETYPE_JPEG], \array_slice((array) getimagesize($file), 0, 3));
        self::assertSame($file, $share->file($p), 'Créée une seule fois');
        $p->color = '#16a34a';
        self::assertNotSame($file, $share->file($p), 'Une nouvelle couleur donne une nouvelle image');
        $p->image = null;
        self::assertNull($share->file($p));
    }
}
