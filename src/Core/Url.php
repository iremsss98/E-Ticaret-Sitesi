<?php

declare(strict_types=1);

namespace App\Core;

/**
 * Uygulamanın kök adresine göre bağlantı üretir. Site bir alt klasörde
 * (ör. http://localhost/kidgo/public/) çalışsa da bağlantılar doğru olur.
 */
final class Url
{
    private static string $base = '';

    public static function setBase(string $base): void
    {
        self::$base = rtrim($base, '/');
    }

    public static function base(): string
    {
        return self::$base;
    }

    public static function to(string $path = '/', array $query = []): string
    {
        $query = array_filter($query, static fn ($v) => $v !== null && $v !== '');
        $url = self::$base . '/' . ltrim($path, '/');
        return $query ? $url . '?' . http_build_query($query) : $url;
    }

    public static function asset(string $path): string
    {
        $url = self::$base . '/' . ltrim($path, '/');
        $file = BASE_PATH . '/public/' . ltrim($path, '/');
        // Önbellek kırıcı: dosya değişince tarayıcı yenisini indirir.
        return is_file($file) ? $url . '?v=' . filemtime($file) : $url;
    }
}
