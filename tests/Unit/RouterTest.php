<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\App;
use App\Core\HttpException;
use App\Core\Router;
use PHPUnit\Framework\TestCase;

final class RouterTest extends TestCase
{
    public function testMatchesStaticAndParameterRoutes(): void
    {
        $r = new Router();
        $r->get('/', ['Home', 'index']);
        $r->get('/ilan/{id}', ['Listing', 'show']);
        $r->post('/ilan/{id}/sil', ['Listing', 'destroy']);

        $this->assertSame([['Home', 'index'], []], $r->match('GET', '/'));
        $this->assertSame([['Listing', 'show'], ['id' => 42]], $r->match('GET', '/ilan/42'));
        $this->assertSame([['Listing', 'show'], ['id' => 42]], $r->match('GET', '/ilan/42/'));
        $this->assertSame([['Listing', 'destroy'], ['id' => 7]], $r->match('POST', '/ilan/7/sil'));
        $this->assertSame([['Listing', 'show'], ['id' => 1]], $r->match('HEAD', '/ilan/1'));
    }

    public function testSlugParameters(): void
    {
        $r = new Router();
        $r->get('/kategori/{slug}', ['Listing', 'byCategory']);
        $this->assertSame([['Listing', 'byCategory'], ['slug' => 'bebek-arabasi-tasima']], $r->match('GET', '/kategori/bebek-arabasi-tasima'));
        foreach (['/kategori/Giyim', '/kategori/-giyim', '/kategori/gi--yim', '/kategori/giyim/../x', '/kategori/'] as $bad) {
            try {
                $r->match('GET', $bad);
                $this->fail("{$bad} eşleşmemeliydi");
            } catch (HttpException $ex) {
                $this->assertSame(404, $ex->status);
            }
        }
    }

    public function testNonNumericIdIsNotFound(): void
    {
        $r = new Router();
        $r->get('/ilan/{id}', ['Listing', 'show']);
        $this->expectExceptionObject(new HttpException(404));
        $r->match('GET', '/ilan/abc');
    }

    public function testWrongMethodIs405(): void
    {
        $r = new Router();
        $r->post('/cikis', ['Auth', 'logout']);
        try {
            $r->match('GET', '/cikis');
            $this->fail('405 bekleniyordu');
        } catch (HttpException $ex) {
            $this->assertSame(405, $ex->status);
        }
    }

    public function testApplicationRoutesAreRegistered(): void
    {
        $routes = App::routes();
        foreach (['/', '/ilanlar', '/ilan/1', '/ilan-ver', '/giris', '/kayit', '/hesabim', '/hesabim/favoriler',
                  '/kategoriler', '/kategori/giyim', '/markalar', '/marka/lego'] as $path) {
            [$handler] = $routes->match('GET', $path);
            $this->assertTrue(method_exists($handler[0], $handler[1]), "{$path} için metot yok");
        }
    }

    /** @dataProvider basePaths */
    public function testDetectBasePath(string $script, string $uri, string $expected): void
    {
        $this->assertSame($expected, App::detectBasePath($script, $uri));
    }

    public static function basePaths(): array
    {
        return [
            'yerleşik sunucu'        => ['/index.php', '/ilanlar?q=a', ''],
            'public doğrudan'        => ['/kidgo/public/index.php', '/kidgo/public/ilanlar', '/kidgo/public'],
            'public kökü'            => ['/kidgo/public/index.php', '/kidgo/public', '/kidgo/public'],
            'kök .htaccess ile'      => ['/kidgo/public/index.php', '/kidgo/ilanlar', '/kidgo'],
            'kök .htaccess ana sayfa'=> ['/kidgo/public/index.php', '/kidgo/', '/kidgo'],
            'publicsiz alt klasör'   => ['/site/index.php', '/site/ilan/3', '/site'],
            'benzer önek'            => ['/kidgo/public/index.php', '/kidgo/publicity', '/kidgo'],
        ];
    }
}
