<?php

declare(strict_types=1);

namespace App;

use App\Controllers\AccountController;
use App\Controllers\AuthController;
use App\Controllers\CatalogController;
use App\Controllers\HomeController;
use App\Controllers\ListingController;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Router;
use App\Core\Session;
use App\Core\Url;
use App\Core\View;
use App\Repositories\CatalogRepository;
use App\Repositories\ListingRepository;
use App\Repositories\UserRepository;
use App\Services\ImageUploader;
use Throwable;

/** İsteği alır, uygun controller'a yönlendirir ve yanıtı döndürür. */
final class App
{
    public function __construct(private readonly array $config)
    {
    }

    public static function routes(): Router
    {
        $r = new Router();

        $r->get('/',               [HomeController::class, 'index']);
        $r->get('/nasil-calisir',  [HomeController::class, 'about']);

        $r->get('/ilanlar',              [ListingController::class, 'index']);
        $r->get('/kategoriler',          [CatalogController::class, 'categories']);
        $r->get('/kategori/{slug}',      [ListingController::class, 'byCategory']);
        $r->get('/markalar',             [CatalogController::class, 'brands']);
        $r->get('/marka/{slug}',         [ListingController::class, 'byBrand']);
        $r->get('/ilan/{id}',            [ListingController::class, 'show']);
        $r->get('/ilan-ver',             [ListingController::class, 'create']);
        $r->post('/ilan-ver',            [ListingController::class, 'store']);
        $r->get('/ilan/{id}/duzenle',    [ListingController::class, 'edit']);
        $r->post('/ilan/{id}/duzenle',   [ListingController::class, 'update']);
        $r->post('/ilan/{id}/sil',       [ListingController::class, 'destroy']);
        $r->post('/ilan/{id}/durum',     [ListingController::class, 'toggleStatus']);
        $r->post('/ilan/{id}/favori',    [ListingController::class, 'toggleFavorite']);

        $r->get('/giris',   [AuthController::class, 'loginForm']);
        $r->post('/giris',  [AuthController::class, 'login']);
        $r->post('/giris/demo', [AuthController::class, 'demoLogin']);
        $r->get('/kayit',   [AuthController::class, 'registerForm']);
        $r->post('/kayit',  [AuthController::class, 'register']);
        $r->post('/cikis',  [AuthController::class, 'logout']);

        $r->get('/hesabim',            [AccountController::class, 'listings']);
        $r->get('/hesabim/favoriler',  [AccountController::class, 'favorites']);
        $r->get('/hesabim/profil',     [AccountController::class, 'profileForm']);
        $r->post('/hesabim/profil',    [AccountController::class, 'updateProfile']);
        $r->get('/hesabim/sifre',      [AccountController::class, 'passwordForm']);
        $r->post('/hesabim/sifre',     [AccountController::class, 'updatePassword']);

        return $r;
    }

    public function handle(Request $request): Response
    {
        $session = new Session();
        $session->start();
        $view = new View(BASE_PATH . '/templates');
        $view->share('appName', $this->config['app']['name']);
        $view->share('demo', (bool) $this->config['app']['demo']);
        $view->share('session', $session);
        $view->share('currentPath', $request->path);
        $view->share('currentUser', null);
        $view->share('catalog', null);

        try {
            $db = Database::connect($this->config['db']);
            $catalog = new CatalogRepository($db);
            $users = new UserRepository($db);
            $view->share('catalog', $catalog);

            if ($id = $session->userId()) {
                $user = $users->find($id);
                $user ? $view->share('currentUser', $user) : $session->destroy();
            }

            [$handler, $params] = self::routes()->match($request->method, $request->path);
            [$class, $method] = $handler;
            $u = $this->config['uploads'];
            $controller = new $class(
                $request, $session, $view, $catalog,
                new ListingRepository($db), $users,
                new ImageUploader($u['dir'], $u['url'], self::maxUploadBytes($u['max_bytes']), $u['max_side']),
                $this->config,
            );
            return $controller->$method(...$params);
        } catch (HttpException $ex) {
            return $this->error($view, $ex->status, $ex->getMessage());
        } catch (Throwable $ex) {
            error_log((string) $ex);
            $message = $this->config['app']['debug']
                ? get_class($ex) . ': ' . $ex->getMessage() . ' (' . basename($ex->getFile()) . ':' . $ex->getLine() . ')'
                : 'Beklenmeyen bir hata oluştu. Lütfen biraz sonra tekrar deneyin.';
            return $this->error($view, 500, $message);
        }
    }

    /** Ayardaki sınır ile php.ini'deki upload_max_filesize'tan küçük olanı. */
    public static function maxUploadBytes(int $configured): int
    {
        $ini = Controllers\Controller::iniBytes((string) ini_get('upload_max_filesize'));
        return $ini > 0 ? min($configured, $ini) : $configured;
    }

    private function error(View $view, int $status, string $message): Response
    {
        try {
            return Response::html($view->render('errors/error', ['title' => 'Hata', 'status' => $status, 'message' => $message]), $status);
        } catch (Throwable) {
            return Response::html('<h1>' . $status . '</h1><p>' . htmlspecialchars($message) . '</p>', $status);
        }
    }

    /** public/index.php'den çağrılır. */
    public static function run(array $config): void
    {
        $base = self::detectBasePath($_SERVER['SCRIPT_NAME'] ?? '/index.php', $_SERVER['REQUEST_URI'] ?? '/');
        Url::setBase($base);
        (new self($config))->handle(Request::fromGlobals($base))->send();
    }

    /**
     * Uygulamanın kök adresini bulur.
     *   php -S ... public/index.php          → ""
     *   /kidgo/public/index.php (doğrudan)    → "/kidgo/public"
     *   /kidgo/ilanlar (kök .htaccess ile public/'e yönlendirilmiş) → "/kidgo"
     */
    public static function detectBasePath(string $scriptName, string $requestUri): string
    {
        $base = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');
        $path = rawurldecode(parse_url($requestUri, PHP_URL_PATH) ?: '/');
        if ($base !== '' && str_ends_with($base, '/public') && !str_starts_with($path . '/', $base . '/')) {
            $base = substr($base, 0, -strlen('/public'));
        }
        return $base;
    }
}
