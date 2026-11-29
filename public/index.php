<?php

declare(strict_types=1);

// PHP'nin yerleşik sunucusunda (php -S) mevcut statik dosyaları doğrudan sun.
if (PHP_SAPI === 'cli-server') {
    $file = __DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
    if (is_file($file) && !str_ends_with($file, '.php')) {
        return false;
    }
}

$config = require dirname(__DIR__) . '/src/bootstrap.php';
App\App::run($config);
