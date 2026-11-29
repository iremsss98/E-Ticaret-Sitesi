<?php

declare(strict_types=1);

/*
 * Uygulamayı ayağa kaldırır: otomatik yükleme, ayarlar, hata yönetimi, oturum.
 * Composer kurulu olmasa da çalışır.
 */

define('BASE_PATH', dirname(__DIR__));

$composer = BASE_PATH . '/vendor/autoload.php';
if (is_file($composer)) {
    require $composer;
} else {
    spl_autoload_register(static function (string $class): void {
        if (str_starts_with($class, 'App\\')) {
            $file = BASE_PATH . '/src/' . str_replace('\\', '/', substr($class, 4)) . '.php';
            if (is_file($file)) {
                require $file;
            }
        }
    });
    require BASE_PATH . '/src/helpers.php';
}

$config = require BASE_PATH . '/config/config.php';

ini_set('display_errors', $config['app']['debug'] ? '1' : '0');
error_reporting(E_ALL);
date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

return $config;
