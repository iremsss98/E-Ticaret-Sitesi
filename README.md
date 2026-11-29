# KİDGO

[![Tests](https://github.com/iremsss98/E-Ticaret-Sitesi/actions/workflows/tests.yml/badge.svg)](https://github.com/iremsss98/E-Ticaret-Sitesi/actions/workflows/tests.yml)
![PHP 8.1+](https://img.shields.io/badge/PHP-8.1%2B-777bb4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8-4479a1?logo=mysql&logoColor=white)
[![License: MIT](https://img.shields.io/badge/license-MIT-green)](LICENSE)

**İkinci el bebek ve çocuk ürünleri ilan sitesi.**
Çocuğu büyüyen aileler kullanılmayan kıyafet, oyuncak ve eşyalarını ilana koyar; ihtiyacı olan aileler onları uygun fiyata bulur.

![Ana sayfa](docs/screenshots/anasayfa.jpg)

> 2023'te bitirme projesi olarak yazıldı; daha sonra aynı fikirle, modern ve güvenli bir PHP mimarisiyle baştan yazıldı.

**En hızlı deneme:** `docker compose up` → http://localhost:8080 → *Giriş yap → Demo hesabıyla giriş yap*

<details>
<summary><strong>English summary</strong></summary>

KİDGO is a second-hand marketplace for baby and children's products, originally my 2023 graduation project
and later rewritten from scratch. It is a framework-free **PHP 8 / MySQL** application with a small hand-written
MVC core (front controller, router, request/response, views, validation) and no frontend framework.

- Listings with up to 8 photos (re-encoded with GD, EXIF stripped), edit/delete/mark as sold, favourites
- 13 categories / 74 subcategories, 50 brands, category and brand pages, faceted search with pagination
- Security: prepared statements, output escaping, CSRF tokens, session fixation protection, login throttling,
  ownership checks, uploads stored outside executable paths
- Tested with PHPUnit: unit tests plus integration tests that run the whole app against a real MySQL database;
  GitHub Actions runs them on PHP 8.1 and 8.3
- One-command local setup with Docker; deployable to any shared PHP hosting ([deployment guide](docs/DEPLOY.md), in Turkish)

Run locally: `docker compose up`, open http://localhost:8080 and use **“Demo hesabıyla giriş yap”** (log in with the demo account).
</details>

## Özellikler

- **13 ana, 74 alt kategori:** bebek arabası ve oto koltuğundan emzirme, uyku, banyo, bebek güvenliği ve okul ürünlerine kadar; başlıkta tüm alt kategorileri gösteren mega menü
- **50 bebek ve çocuk markası:** A–Z marka dizini, anlık marka arama, her marka için ayrı sayfa
- **Kategori ve marka sayfaları:** `/kategori/giyim`, `/marka/lego`; alt kategori çipleri ve ilan sayıları
- **İlan arama ve filtreleme:** kelime, kategori, marka (yalnızca o kategoride ilanı olanlar), yaş aralığı, ürün durumu ve fiyat aralığı; sıralama ve sayfalama
- **İlan başına 8 fotoğrafa kadar:** yüklemeden önce önizleme ve boyut/adet kontrolü; düzenlerken fotoğraf silme, kapak seçme ve ekleme
- **İlan detayı:** küçük resimli fotoğraf galerisi (ok tuşları ve kaydırma ile gezinme), etiketler, satıcı kartı, benzer ilanlar
- **İlan yönetimi:** ilan ver, düzenle, sil, “satıldı” olarak işaretle
- **Favoriler:** beğenilen ilanları kaydetme
- **Üyelik:** kayıt, giriş, profil düzenleme, şifre değiştirme
- **Gizlilik:** satıcının telefonu ve e-postası yalnızca giriş yapmış üyelere gösterilir
- **Mobil uyumlu**, JavaScript kapalıyken de çalışan arayüz

| Kategori sayfası | İlan detayı |
|---|---|
| ![Kategori sayfası](docs/screenshots/kategori.jpg) | ![İlan detayı](docs/screenshots/ilan-detay.jpg) |
| **Tüm kategoriler menüsü** | **Markalar** |
| ![Mega menü](docs/screenshots/mega-menu.jpg) | ![Markalar](docs/screenshots/markalar.jpg) |
| **İlan ver** | **Hesabım** |
| ![İlan ver](docs/screenshots/ilan-ver.jpg) | ![Hesabım](docs/screenshots/hesabim.jpg) |

<p align="center">
  <img src="docs/screenshots/mobil-anasayfa.jpg" alt="Mobil ana sayfa" width="260">
  <img src="docs/screenshots/mobil-kategori.jpg" alt="Mobil kategori sayfası" width="260">
</p>

## Teknolojiler

- **PHP 8.1+** (framework yok; küçük, okunabilir bir MVC yapısı)
- **MySQL / MariaDB** (PDO, hazırlanmış sorgular, transaction)
- Saf **HTML + CSS + JavaScript** (Bootstrap veya hazır tema yok)
- **PHPUnit**: birim testleri ve uygulamayı gerçek veritabanıyla uçtan uca çalıştıran entegrasyon testleri
- **GitHub Actions**: her gönderimde PHP 8.1 ve 8.3 ile testler
- **Docker**: tek komutla site + veritabanı

## Kurulum

### En kolay yol: Docker

[Docker Desktop](https://www.docker.com/products/docker-desktop/) kuruluysa proje klasöründe:

```bash
docker compose up
```

İlk açılışta veritabanı, tablolar ve örnek veriler otomatik kurulur. Site http://localhost:8080 adresinde,
demo modu açık olarak çalışır. Kapatmak için `Ctrl+C`; verileri de silmek için:

```bash
docker compose down -v
```

### Docker olmadan (XAMPP veya kendi PHP/MySQL kurulumunuz)

#### Gereksinimler

PHP 8.1 veya üstü (`pdo_mysql`, `gd`, `fileinfo`, `mbstring` eklentileriyle) ve MySQL 5.7+ / MariaDB 10.3+.
XAMPP bunların hepsini içerir.

#### 1. Veritabanı

```bash
mysql -u root -p -e "CREATE DATABASE kidgo CHARACTER SET utf8mb4 COLLATE utf8mb4_turkish_ci"
```

```bash
mysql -u root -p kidgo < database/schema.sql
```

```bash
mysql -u root -p kidgo < database/seed.sql
```

Ya da 2. adımdaki ayarları yaptıktan sonra kurulum komutuyla:

```bash
php bin/install.php --seed
```

phpMyAdmin kullanıyorsanız `kidgo` veritabanını oluşturup önce `schema.sql`, sonra `seed.sql` dosyasını içe aktarın.
`seed.sql` örnek kategori, marka ve ilanları ekler. Demo hesapların şifresi `demo1234`:
`ayse@example.com`, `mehmet@example.com`, `zeynep@example.com`.

#### Daha önce kurduysanız: veritabanı güncellemesi

Çoklu fotoğraf özelliğinden önce kurulmuş bir veritabanını, verileri silmeden güncellemek için:

```bash
mysql -u root -p kidgo < database/migrations/001_listing_images.sql
```

#### 2. Ayarlar

Varsayılan bağlantı `root` kullanıcısı ve boş şifreyle `127.0.0.1/kidgo` veritabanıdır (XAMPP varsayılanı).
Farklıysa `config/config.local.example.php` dosyasını `config/config.local.php` adıyla kopyalayıp düzenleyin (git'e eklenmez):

```php
<?php
return [
    'db'  => ['user' => 'kidgo', 'password' => 'gizli-sifre'],
    'app' => ['debug' => true],
];
```

Aynı ayarlar ortam değişkenleriyle de verilebilir: `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER`, `DB_PASSWORD`, `APP_DEBUG`, `APP_DEMO`.

#### 3. Çalıştırma

**PHP'nin yerleşik sunucusuyla** (en kolayı):

```bash
composer serve
```

Composer yoksa aynı komut:

```bash
php -d upload_max_filesize=6M -d post_max_size=50M -S localhost:8000 -t public public/index.php
```

PHP'nin varsayılan yükleme sınırları (dosya başına 2 MB, istek başına 8 MB) birden fazla fotoğraf için düşüktür.
Apache ve PHP-FPM sunucularında `public/.htaccess` ve `public/.user.ini` bu sınırları otomatik yükseltir; XAMPP'ta gerekirse `php.ini` içinde `upload_max_filesize = 6M` ve `post_max_size = 50M` yapın.

Ardından tarayıcıda http://localhost:8000 adresini açın.

**XAMPP / Apache ile:** projeyi `htdocs/kidgo` klasörüne kopyalayın ve http://localhost/kidgo/ adresini açın.
`.htaccess` dosyaları istekleri `public/` klasörüne yönlendirir; `mod_rewrite` açık olmalıdır.

### Testler

```bash
composer install
```

```bash
composer test
```

Birim testleri veritabanı gerektirmez. Entegrasyon testleri `kidgo_test` adlı bir veritabanını her çalıştırmada
sıfırdan kurar (bağlantı `DB_*` ortam değişkenleriyle verilir); veritabanına bağlanamazsa atlanır.

```bash
DB_USER=root DB_PASSWORD= composer test
```

## Yayına alma

Ücretsiz bir PHP hostingde canlı demo açmak için adım adım rehber: [docs/DEPLOY.md](docs/DEPLOY.md).
Demo modunda üstte "demo site" uyarısı çıkar ve giriş sayfasında tek tıkla demo hesabıyla girilebilir.
Ziyaretçilerin eklediklerini temizlemek için `php bin/install.php --reset` komutu günlük olarak çalıştırılabilir.

## Proje yapısı

```
├── .github/workflows/       GitHub Actions (testler)
├── bin/install.php          Kurulum / demo sıfırlama komutu
├── config/config.php        Ayarlar (config.local.php ile ezilebilir)
├── database/
│   ├── schema.sql           Tablolar (kategoriler iki seviyeli ağaç: parent_id)
│   ├── migrations/          Mevcut veritabanları için güncellemeler
│   └── seed.sql             Kategoriler, markalar ve örnek ilanlar
├── public/                  Web kökü: yalnızca bu klasör dışarı açıktır
│   ├── index.php            Tek giriş noktası (front controller)
│   ├── assets/              CSS, JS, logo, demo görseller
│   └── uploads/listings/    Kullanıcıların yüklediği fotoğraflar
├── src/
│   ├── App.php              Yollar (routes) ve istek akışı
│   ├── Core/                Router, Request, Response, Session, View, Validator
│   ├── Controllers/         Sayfa mantığı (Home, Listing, Catalog, Auth, Account)
│   ├── Repositories/        Veritabanı sorguları
│   ├── Services/            Fotoğraf yükleme, kurulum
│   └── helpers.php          e(), url(), format_price() gibi şablon yardımcıları
├── templates/               Sayfa şablonları (layout + parçalar)
├── tests/
│   ├── Unit/                Birim testleri
│   └── Integration/         Uygulamayı gerçek veritabanıyla çalıştıran testler
├── docs/DEPLOY.md           Yayına alma rehberi
├── Dockerfile
└── docker-compose.yml
```

### Adresler

| Adres | Sayfa |
|---|---|
| `/` | Ana sayfa |
| `/ilanlar?q=&kategori=&marka=&yas=&durum=&min=&max=&sirala=` | Arama ve filtreleme |
| `/kategoriler`, `/kategori/{slug}` | Kategori dizini ve kategori sayfası (alt kategoriler dahil) |
| `/markalar`, `/marka/{slug}` | A–Z marka dizini ve marka sayfası |
| `/ilan/{id}` | İlan detayı |
| `/ilan-ver`, `/ilan/{id}/duzenle` | İlan formu |
| `/giris`, `/kayit` | Üyelik |
| `/hesabim`, `/hesabim/favoriler`, `/hesabim/profil`, `/hesabim/sifre` | Hesap |

## Güvenlik

- Tüm sorgular hazırlanmış (prepared) sorgularla çalışır; SQL injection'a karşı korumalıdır.
- Ekrana yazılan her veri `e()` ile kaçışlanır (XSS koruması).
- Tüm formlarda CSRF anahtarı doğrulanır.
- Şifreler `password_hash` ile saklanır. Girişte oturum kimliği yenilenir ve art arda hatalı denemeler geçici olarak engellenir.
- Yüklenen fotoğrafların içeriği kontrol edilir, GD ile yeniden çizilir (gömülü kod ve EXIF/konum bilgisi temizlenir) ve rastgele adla kaydedilir. `uploads/` klasöründe betik çalıştırılamaz.
- Kullanıcılar yalnızca kendi ilanlarını düzenleyip silebilir.

## Kategori ve marka eklemek

Kategoriler `categories` tablosunda iki seviyelidir: `parent_id` boş olanlar ana kategori, dolu olanlar alt kategoridir.
İlanlar alt kategorilere bağlanır; ana kategori sayfası tüm alt kategorilerin ilanlarını gösterir. Yeni bir alt kategori veya marka için tabloya satır eklemek yeterlidir; menüler ve dizinler otomatik güncellenir.

```sql
INSERT INTO categories (parent_id, name, slug, sort_order) VALUES (4, 'Ahşap Oyuncak', 'ahsap-oyuncak', 10);
INSERT INTO brands (name, slug) VALUES ('Janod', 'janod');
```

`slug` yalnızca küçük harf, rakam ve tire içermelidir (Türkçe karakter yok).

## Demo görseller

`public/assets/img/demo/` altındaki ilan görselleri örnek verilerin boş görünmemesi için emojilerden üretilmiş yer tutuculardır.
Gerçek kullanımda kullanıcıların yüklediği fotoğraflar `public/uploads/listings/` altına kaydedilir.
