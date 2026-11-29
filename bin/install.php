<?php

declare(strict_types=1);

/*
 * KİDGO kurulum komutu.
 *
 *   php bin/install.php            Tabloları kurar (veritabanı boşsa)
 *   php bin/install.php --seed     Tabloları kurar ve örnek verileri yükler
 *   php bin/install.php --reset    Her şeyi siler, örnek verileri yeniden yükler,
 *                                  yüklenen fotoğrafları temizler (demo sıfırlama; cron'a uygun)
 *
 * Veritabanı bilgileri config/config.php ve config/config.local.php'den
 * ya da DB_* ortam değişkenlerinden okunur.
 */

use App\Core\Database;
use App\Services\Installer;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$config = require dirname(__DIR__) . '/src/bootstrap.php';
$args = array_slice($argv, 1);
$seed = in_array('--seed', $args, true);
$reset = in_array('--reset', $args, true);

if (array_diff($args, ['--seed', '--reset']) || in_array('--help', $args, true)) {
    fwrite(STDERR, "Kullanım: php bin/install.php [--seed | --reset]\n");
    exit(1);
}

try {
    $db = Database::connect($config['db']);
} catch (PDOException $ex) {
    fwrite(STDERR, "Veritabanına bağlanılamadı: {$ex->getMessage()}\n");
    fwrite(STDERR, "config/config.local.php dosyasındaki 'db' ayarlarını kontrol edin.\n");
    exit(1);
}

$installer = new Installer($db, BASE_PATH);

if ($installer->isInstalled() && !$reset) {
    echo "Tablolar zaten kurulu; hiçbir şey değiştirilmedi.\n";
    echo "Her şeyi silip örnek verilerle baştan kurmak için: php bin/install.php --reset\n";
    exit(0);
}

$n = $installer->installSchema();
echo "Tablolar kuruldu ({$n} ifade).\n";

if ($seed || $reset) {
    $n = $installer->seed();
    echo "Örnek veriler yüklendi ({$n} ifade). Demo hesapların şifresi: demo1234\n";
}
if ($reset) {
    $n = $installer->clearUploads($config['uploads']['dir']);
    echo "Yüklenen {$n} fotoğraf silindi.\n";
}
echo "Tamam.\n";
