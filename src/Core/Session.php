<?php

declare(strict_types=1);

namespace App\Core;

/** Oturum, tek seferlik mesajlar (flash), eski form verisi ve CSRF koruması. */
final class Session
{
    /** Komut satırında (testler) PHP oturumu yerine bellekte bir dizi kullanılır. */
    private static bool $native = false;

    public function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        if (PHP_SAPI === 'cli') {
            $_SESSION ??= [];
            return;
        }
        self::$native = true;
        session_name('kidgo_session');
        session_set_cookie_params([
            'path'     => Url::base() . '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        ]);
        session_start();
    }

    public function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public function set(string $key, mixed $value): void
    {
        $_SESSION[$key] = $value;
    }

    public function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    /** Oturum sabitleme saldırılarına karşı kimliği yeniler. */
    public function regenerate(): void
    {
        if (self::$native) {
            session_regenerate_id(true);
        }
    }

    public function destroy(): void
    {
        $_SESSION = [];
        if (!self::$native) {
            return;
        }
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $p['path'], $p['domain'], $p['secure'], $p['httponly']);
        }
        session_destroy();
    }

    // --- Kimlik -------------------------------------------------------------

    public function userId(): ?int
    {
        $id = $_SESSION['user_id'] ?? null;
        return is_int($id) ? $id : null;
    }

    public function login(int $userId): void
    {
        $this->regenerate();
        $_SESSION['user_id'] = $userId;
    }

    // --- Flash mesajları ----------------------------------------------------

    public function flash(string $message, string $type = 'success'): void
    {
        $_SESSION['_flash'][] = ['message' => $message, 'type' => $type];
    }

    /** @return list<array{message: string, type: string}> */
    public function pullFlashes(): array
    {
        $f = $_SESSION['_flash'] ?? [];
        unset($_SESSION['_flash']);
        return $f;
    }

    // --- Hatalı formdan sonra girilenleri ve hataları geri doldurma ----------

    public function flashInput(array $old, array $errors): void
    {
        $_SESSION['_old'] = $old;
        $_SESSION['_errors'] = $errors;
    }

    /** @return array{0: array, 1: array} [eski girdiler, hatalar] */
    public function pullInput(): array
    {
        $r = [$_SESSION['_old'] ?? [], $_SESSION['_errors'] ?? []];
        unset($_SESSION['_old'], $_SESSION['_errors']);
        return $r;
    }

    // --- CSRF ---------------------------------------------------------------

    public function csrfToken(): string
    {
        if (empty($_SESSION['_csrf'])) {
            $_SESSION['_csrf'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['_csrf'];
    }

    public function verifyCsrf(string $token): bool
    {
        return $token !== '' && hash_equals($this->csrfToken(), $token);
    }
}
