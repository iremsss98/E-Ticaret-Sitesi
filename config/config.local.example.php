<?php
/*
 * Örnek yerel ayar dosyası.
 * Bu dosyayı config/config.local.php adıyla kopyalayıp kendi bilgilerinizi yazın.
 * config.local.php git'e eklenmez; şifreler depoya girmez.
 */
return [
    'app' => [
        'debug' => false,   // yalnızca geliştirirken true yapın
        'demo'  => true,    // canlı demo: üstte uyarı bandı + tek tıkla demo hesap girişi
    ],
    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'kidgo',
        'user'     => 'kullanici_adi',
        'password' => 'sifre',
    ],
];
