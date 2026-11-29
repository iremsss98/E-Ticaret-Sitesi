<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\HttpException;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\View;
use App\Repositories\CatalogRepository;
use App\Repositories\ListingRepository;
use App\Repositories\UserRepository;
use App\Services\ImageUploader;

/** Tüm controller'ların ortak bağımlılıkları ve yardımcıları. */
abstract class Controller
{
    public function __construct(
        protected readonly Request $request,
        protected readonly Session $session,
        protected readonly View $view,
        protected readonly CatalogRepository $catalog,
        protected readonly ListingRepository $listings,
        protected readonly UserRepository $users,
        protected readonly ImageUploader $uploader,
        protected readonly array $config,
    ) {
    }

    protected function render(string $template, array $data = [], int $status = 200): Response
    {
        return Response::html($this->view->render($template, $data), $status);
    }

    /** Giriş yapmamışsa giriş sayfasına gönderilecek Response, yaptıysa null. */
    protected function guard(): ?Response
    {
        if ($this->session->userId() !== null) {
            return null;
        }
        $this->session->flash('Devam etmek için giriş yapın.', 'info');
        return Response::redirect('/giris', ['devam' => $this->request->path]);
    }

    protected function userId(): int
    {
        return $this->session->userId() ?? throw new HttpException(403);
    }

    /** POST isteklerinde CSRF anahtarını doğrular. */
    protected function verifyCsrf(): void
    {
        // Gönderilen veri post_max_size'ı aşarsa PHP formu tamamen boşaltır; anlaşılır bir hata ver.
        $limit = self::iniBytes((string) ini_get('post_max_size'));
        if ($limit > 0 && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > $limit) {
            throw new HttpException(413, 'Yüklediğin fotoğrafların toplam boyutu çok büyük (en fazla '
                . round($limit / 1048576) . ' MB). Daha az ya da daha küçük fotoğraf seçip tekrar dene.');
        }
        if (!$this->session->verifyCsrf($this->request->input('_token'))) {
            throw new HttpException(400, 'Formun süresi dolmuş. Lütfen sayfayı yenileyip tekrar deneyin.');
        }
    }

    /** "8M" gibi php.ini boyutlarını bayta çevirir. */
    public static function iniBytes(string $value): int
    {
        $value = trim($value);
        $n = (int) $value;
        return match (strtolower(substr($value, -1))) {
            'g' => $n * 1024 ** 3,
            'm' => $n * 1024 ** 2,
            'k' => $n * 1024,
            default => $n,
        };
    }

    /** Hatalı formu girilen değerler ve hatalarla birlikte geri gönderir. */
    protected function back(string $path, array $old, array $errors): Response
    {
        $this->session->flashInput($old, $errors);
        return Response::redirect($path);
    }

    /** Yönlendirme hedefi yalnızca site içi bir yol olabilir (açık yönlendirme koruması). */
    protected function safeRedirectPath(string $path, string $fallback = '/'): string
    {
        return preg_match('#^/(?!/)[\w\-/çğıöşüÇĞİÖŞÜ]*$#u', $path) ? $path : $fallback;
    }
}
