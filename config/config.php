<?php
/*
 * Uygulama ayarları.
 *
 * Değerler ortam değişkenlerinden okunur. Yerel değişiklikler için bu dosyayı
 * düzenlemek yerine config/config.local.php oluşturup aynı yapıda yalnızca
 * değiştirmek istediğiniz anahtarları döndürebilirsiniz (git'e eklenmez).
 */

$env = static fn (string $key, $default = null) => ($v = getenv($key)) === false || $v === '' ? $default : $v;

$config = [
    'app' => [
        'name'  => 'KİDGO',
        'debug' => filter_var($env('APP_DEBUG', false), FILTER_VALIDATE_BOOL),
        // Demo modu: üstte "demo site" uyarısı ve giriş sayfasında tek tıkla demo hesap girişi.
        'demo'       => filter_var($env('APP_DEMO', false), FILTER_VALIDATE_BOOL),
        'demo_email' => $env('APP_DEMO_EMAIL', 'ayse@example.com'),
    ],
    'db' => [
        'host'     => $env('DB_HOST', '127.0.0.1'),
        'port'     => (int) $env('DB_PORT', 3306),
        'name'     => $env('DB_NAME', 'kidgo'),
        'user'     => $env('DB_USER', 'root'),
        'password' => $env('DB_PASSWORD', ''),
    ],
    'uploads' => [
        'dir'       => dirname(__DIR__) . '/public/uploads/listings',
        'url'       => 'uploads/listings',
        'max_bytes' => 5 * 1024 * 1024,
        'max_side'  => 1200,
    ],
    'listings_per_page' => 12,
];

$local = __DIR__ . '/config.local.php';
if (is_file($local)) {
    $config = array_replace_recursive($config, require $local);
}

return $config;
