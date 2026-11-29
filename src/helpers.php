<?php

declare(strict_types=1);

use App\Core\Url;

/** HTML çıktısı için güvenli kaçış. */
function e(mixed $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/** Uygulama içi bağlantı üretir: url('/ilanlar', ['q' => 'araba']). */
function url(string $path = '/', array $query = []): string
{
    return Url::to($path, $query);
}

/** public/ altındaki statik dosyanın adresi. */
function asset(string $path): string
{
    return Url::asset($path);
}

/** 1250 → "1.250 TL" */
function format_price(int|string $price): string
{
    return number_format((int) $price, 0, ',', '.') . ' TL';
}

const LISTING_CONDITIONS = [
    'new'      => 'Yeni / Etiketli',
    'like_new' => 'Yeni gibi',
    'good'     => 'İyi',
    'fair'     => 'Kullanılmış',
];

function condition_label(string $condition): string
{
    return LISTING_CONDITIONS[$condition] ?? $condition;
}

/** "3 gün önce" gibi göreli tarih. */
function time_ago(string $datetime): string
{
    $diff = time() - strtotime($datetime);
    return match (true) {
        $diff < 60        => 'az önce',
        $diff < 3600      => intdiv($diff, 60) . ' dakika önce',
        $diff < 86400     => intdiv($diff, 3600) . ' saat önce',
        $diff < 86400 * 30 => intdiv($diff, 86400) . ' gün önce',
        default           => date('d.m.Y', strtotime($datetime)),
    };
}

/** Türkçe ay adlarıyla "Ocak 2025". */
function month_year(string $datetime): string
{
    $months = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
    $ts = strtotime($datetime);
    return $months[(int) date('n', $ts) - 1] . ' ' . date('Y', $ts);
}

/** Formlara eklenecek gizli CSRF alanı. */
function csrf_field(): string
{
    return '<input type="hidden" name="_token" value="' . e((new App\Core\Session())->csrfToken()) . '">';
}

/** Form alanının hata mesajı (varsa). */
function field_error(array $errors, string $field): string
{
    return isset($errors[$field]) ? '<p class="field-error" id="' . e($field) . '-error">' . e($errors[$field]) . '</p>' : '';
}

/** Hatalı alan için ek nitelikler. */
function invalid_attr(array $errors, string $field): string
{
    return isset($errors[$field]) ? ' aria-invalid="true" aria-describedby="' . e($field) . '-error"' : '';
}

const TR_CITIES = [
    'Adana', 'Adıyaman', 'Afyonkarahisar', 'Ağrı', 'Aksaray', 'Amasya', 'Ankara', 'Antalya', 'Ardahan', 'Artvin',
    'Aydın', 'Balıkesir', 'Bartın', 'Batman', 'Bayburt', 'Bilecik', 'Bingöl', 'Bitlis', 'Bolu', 'Burdur', 'Bursa',
    'Çanakkale', 'Çankırı', 'Çorum', 'Denizli', 'Diyarbakır', 'Düzce', 'Edirne', 'Elazığ', 'Erzincan', 'Erzurum',
    'Eskişehir', 'Gaziantep', 'Giresun', 'Gümüşhane', 'Hakkari', 'Hatay', 'Iğdır', 'Isparta', 'İstanbul', 'İzmir',
    'Kahramanmaraş', 'Karabük', 'Karaman', 'Kars', 'Kastamonu', 'Kayseri', 'Kilis', 'Kırıkkale', 'Kırklareli',
    'Kırşehir', 'Kocaeli', 'Konya', 'Kütahya', 'Malatya', 'Manisa', 'Mardin', 'Mersin', 'Muğla', 'Muş', 'Nevşehir',
    'Niğde', 'Ordu', 'Osmaniye', 'Rize', 'Sakarya', 'Samsun', 'Şanlıurfa', 'Siirt', 'Sinop', 'Şırnak', 'Sivas',
    'Tekirdağ', 'Tokat', 'Trabzon', 'Tunceli', 'Uşak', 'Van', 'Yalova', 'Yozgat', 'Zonguldak',
];

/** Satır içi SVG simge (Lucide tarzı, 24x24, stroke). */
function icon(string $name, string $class = 'icon'): string
{
    $paths = [
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m20 20-3.5-3.5"/>',
        'plus'   => '<path d="M12 5v14M5 12h14"/>',
        'heart'  => '<path d="M19 14c1.5-1.5 3-3.2 3-5.5A5.5 5.5 0 0 0 12 5.5 5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4 3 5.5l7 7Z"/>',
        'user'   => '<circle cx="12" cy="8" r="4"/><path d="M4 21a8 8 0 0 1 16 0"/>',
        'pin'    => '<path d="M12 22s7-6.2 7-12a7 7 0 0 0-14 0c0 5.8 7 12 7 12Z"/><circle cx="12" cy="10" r="2.5"/>',
        'phone'  => '<path d="M22 16.9v3a2 2 0 0 1-2.2 2 19.8 19.8 0 0 1-8.6-3.1 19.5 19.5 0 0 1-6-6A19.8 19.8 0 0 1 2.1 4.2 2 2 0 0 1 4.1 2h3a2 2 0 0 1 2 1.7c.1 1 .4 1.9.7 2.8a2 2 0 0 1-.5 2.1L8 9.9a16 16 0 0 0 6 6l1.3-1.3a2 2 0 0 1 2.1-.5c.9.3 1.8.6 2.8.7a2 2 0 0 1 1.7 2Z"/>',
        'mail'   => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m22 7-10 6L2 7"/>',
        'edit'   => '<path d="M12 20h9"/><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"/>',
        'trash'  => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
        'check'  => '<path d="M20 6 9 17l-5-5"/>',
        'filter' => '<path d="M3 5h18l-7 8v6l-4 2v-8Z"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10Z"/><path d="m9 12 2 2 4-4"/>',
        'recycle'=> '<path d="M7 19H4.8a1.8 1.8 0 0 1-1.6-2.7L7 9.5"/><path d="m11 19h8.2a1.8 1.8 0 0 0 1.6-2.7L19 13"/><path d="m14 16-3 3 3 3"/><path d="M8.3 13.6 7 9.5l-4.1 1.3"/><path d="m9.3 5.4 1.1-1.8a1.8 1.8 0 0 1 3.1 0l3.9 6.7"/><path d="m13.4 9.5 4 1.3 1.2-4.1"/>',
        'chat'   => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2Z"/>',
        'logout' => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
        'menu'   => '<path d="M4 6h16M4 12h16M4 18h16"/>',
        'camera' => '<path d="M14.5 4h-5L7 7H4a2 2 0 0 0-2 2v9a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2h-3Z"/><circle cx="12" cy="13" r="3"/>',
    ];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">'
        . ($paths[$name] ?? '') . '</svg>';
}

/** Kategori sayfasının adresi; ek filtreler sorgu olarak eklenir. */
function category_url(array $category, array $query = []): string
{
    return url('/kategori/' . $category['slug'], $query);
}

/** Marka sayfasının adresi. */
function brand_url(array $brand, array $query = []): string
{
    return url('/marka/' . $brand['slug'], $query);
}
