<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\App;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Services\Installer;
use PDO;
use PHPUnit\Framework\TestCase;

/**
 * Uygulamayı gerçek bir MySQL veritabanına karşı, HTTP sunucusu olmadan çalıştırır.
 * Veritabanı DB_* ortam değişkenleriyle verilir (phpunit.xml: DB_NAME=kidgo_test).
 * Bağlanılamazsa testler atlanır.
 */
abstract class IntegrationTestCase extends TestCase
{
    protected static array $config;
    protected static PDO $db;
    protected static string $uploadDir;

    public static function setUpBeforeClass(): void
    {
        $config = require BASE_PATH . '/config/config.php';
        self::$uploadDir = sys_get_temp_dir() . '/kidgo-test-uploads-' . getmypid();
        $config['uploads']['dir'] = self::$uploadDir;
        $config['app']['debug'] = true;
        static::$config = $config;

        try {
            self::$db = Database::connect($config['db']);
        } catch (\PDOException $ex) {
            // CI'da (REQUIRE_DB=1) veritabanı yoksa test atlanmaz, başarısız olur.
            if (getenv('REQUIRE_DB')) {
                throw $ex;
            }
            self::markTestSkipped('Test veritabanına bağlanılamadı: ' . $ex->getMessage());
        }
        $installer = new Installer(self::$db, BASE_PATH);
        $installer->installSchema();
        $installer->seed();
    }

    public static function tearDownAfterClass(): void
    {
        array_map('unlink', glob(self::$uploadDir . '/*') ?: []);
        @rmdir(self::$uploadDir);
    }

    protected function setUp(): void
    {
        $_SESSION = [];   // her test yeni bir ziyaretçi
        $_GET = [];
    }

    /** Uygulamaya bir istek gönderir; oturum $_SESSION üzerinden istekler arasında korunur. */
    protected function request(string $method, string $path, array $data = [], array $files = []): Response
    {
        [$path, $qs] = array_pad(explode('?', $path, 2), 2, '');
        parse_str($qs, $query);
        $_GET = $query;
        return (new App(static::$config))->handle(new Request($method, $path, $query, $data, $files));
    }

    protected function get(string $path): Response
    {
        return $this->request('GET', $path);
    }

    /** CSRF anahtarını otomatik ekleyerek POST gönderir. */
    protected function post(string $path, array $data = [], array $files = []): Response
    {
        return $this->request('POST', $path, $data + ['_token' => (new Session())->csrfToken()], $files);
    }

    protected function loginAs(string $email, string $password = 'demo1234'): void
    {
        $r = $this->post('/giris', ['email' => $email, 'password' => $password]);
        $this->assertSame(303, $r->status, 'Giriş başarısız');
    }

    protected function assertRedirect(Response $r, string $path): void
    {
        $this->assertSame(303, $r->status, "Yönlendirme bekleniyordu, {$r->status} geldi");
        $this->assertSame($path, $r->headers['Location'] ?? null);
    }

    /** Geçici bir JPEG dosyası; $_FILES'taki tek dosya biçiminde. */
    protected function fakeImage(string $name = 'foto.jpg', int $w = 640, int $h = 480): array
    {
        $tmp = tempnam(sys_get_temp_dir(), 'img');
        $img = imagecreatetruecolor($w, $h);
        imagefill($img, 0, 0, imagecolorallocate($img, random_int(0, 255), 120, 90));
        imagejpeg($img, $tmp);
        return ['name' => $name, 'tmp_name' => $tmp, 'error' => UPLOAD_ERR_OK, 'size' => filesize($tmp)];
    }

    /** Birden fazla dosyayı PHP'nin name="images[]" yapısına çevirir. */
    protected function multiFiles(array ...$files): array
    {
        $out = ['name' => [], 'tmp_name' => [], 'error' => [], 'size' => []];
        foreach ($files as $f) {
            foreach ($out as $k => $_) {
                $out[$k][] = $f[$k];
            }
        }
        return $out;
    }

    protected function scalar(string $sql, array $params = []): mixed
    {
        $st = self::$db->prepare($sql);
        $st->execute($params);
        return $st->fetchColumn();
    }
}
