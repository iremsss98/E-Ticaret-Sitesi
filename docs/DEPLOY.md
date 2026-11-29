# Yayına alma rehberi

KİDGO, PHP 8.1+ ve MySQL/MariaDB çalıştıran her sunucuda çalışır. Aşağıdaki adımlar
ücretsiz bir paylaşımlı hosting (ör. **alwaysdata** ücretsiz planı) ya da cPanel'li
herhangi bir hosting için geçerlidir. Panel menülerinin adları sağlayıcıya göre biraz farklı olabilir.

## 1. Veritabanı oluşturun

Hosting panelinin **Veritabanları → MySQL** bölümünden:

1. Yeni bir veritabanı oluşturun (ör. `hesabim_kidgo`).
2. Bir veritabanı kullanıcısı oluşturup bu veritabanına tam yetki verin.
3. Panelde yazan **sunucu adresini** (host), veritabanı adını, kullanıcı adını ve şifreyi not edin.

## 2. Dosyaları sunucuya alın

**SSH ve Git varsa** (alwaysdata'da var):

```bash
git clone https://github.com/iremsss98/E-Ticaret-Sitesi.git kidgo
```

**Yoksa:** GitHub'da **Code → Download ZIP** ile indirip dosya yöneticisi ya da FTP ile yükleyin.

## 3. Ayar dosyasını oluşturun

`config/config.local.example.php` dosyasını `config/config.local.php` adıyla kopyalayın
ve 1. adımdaki bilgileri yazın. Canlı demo için `'demo' => true` bırakın.

```bash
cp kidgo/config/config.local.example.php kidgo/config/config.local.php
```

> Şifreler yalnızca sunucudaki bu dosyada durur; depoya girmez (`.gitignore`).

## 4. Tabloları ve örnek verileri kurun

SSH varsa:

```bash
php kidgo/bin/install.php --seed
```

SSH yoksa phpMyAdmin'de veritabanını seçip önce `database/schema.sql`, sonra `database/seed.sql` dosyasını içe aktarın.

## 5. Siteyi `public/` klasörüne yönlendirin

Panelin **Siteler / Domains** bölümünde sitenin kök dizinini (document root) projenin
`public/` klasörü olarak ayarlayın, ör. `/home/hesabim/kidgo/public`.

Kök dizini değiştiremiyorsanız proje klasörünü olduğu gibi yükleyin: kök dizindeki
`.htaccess` istekleri otomatik olarak `public/` klasörüne yönlendirir (Apache gerekir).

## 6. Kontrol

- Ana sayfa açılıyor ve ilanlar görünüyor mu?
- **Giriş yap → Demo hesabıyla giriş yap** çalışıyor mu?
- Fotoğraflı bir ilan verebiliyor musunuz? Veremiyorsanız `public/uploads/listings`
  klasörünün yazılabilir olduğundan emin olun.
- Hata görürseniz geçici olarak `config.local.php` içinde `'debug' => true` yapıp mesajı okuyun, sonra geri kapatın.

## 7. (İsteğe bağlı) Demo verilerini her gece sıfırlayın

Ziyaretçilerin eklediği ilanları temizlemek için panelin **Zamanlanmış görevler / Cron** bölümüne
günde bir kez çalışacak şu komutu ekleyin:

```bash
php /home/hesabim/kidgo/bin/install.php --reset
```

## Güncelleme

Yeni bir sürümü almak için:

```bash
cd kidgo && git pull
```

Veritabanı yapısı değiştiyse `database/migrations/` klasöründeki yeni dosyaları sırayla çalıştırın.
