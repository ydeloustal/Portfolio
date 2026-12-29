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

    public function testShareImageComposesScreensOfAMobileApp(): void
    {
        $p = new Project();
        [$p->slug, $p->kind, $p->color, $p->image] = ['app', 'mobile', '#c4f03c', $this->make('grand.webp', 1280, 800)];
        $p->screens = array_map(fn (int $i) => ['src' => $this->make("tel-$i.webp", 390, 844), 'label' => 'Écran'], [1, 2, 3, 4]);
        $img = imagecreatefromjpeg((string) (new ShareImage($this->dir))->file($p));
        \assert(false !== $img);
        $dark = static fn (int $x) => array_sum(\array_slice(array_values(imagecolorsforindex($img, (int) imagecolorat($img, $x, 400))), 0, 3)) < 60;
        self::assertSame([true, true, true], array_map($dark, [275, 605, 935]), 'Trois téléphones côte à côte');
        self::assertFalse($dark(60), 'Aplat du projet autour');
    }

    public function testUnwritableFolderIsNotAnError(): void
    {
        if (0 === posix_getuid()) {
            self::markTestSkipped('root écrit partout');
        }
        $path = $this->make('capture.webp', 900, 600);
        mkdir($this->dir.'/v', 0555);
        self::assertSame(0, (new ImageVariants($this->dir))->generate($path));
        self::assertSame($path, (new ImageVariants($this->dir))->describe($path)['src'] ?? null, 'L’original reste servi');
        chmod($this->dir.'/v', 0775);
    }
}
