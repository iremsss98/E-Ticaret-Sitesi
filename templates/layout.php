<?php
/**
 * Ana sayfa iskeleti.
 * @var string $content  @var ?string $title  @var ?array $currentUser
 * @var \App\Core\Session $session  @var ?\App\Repositories\CatalogRepository $catalog
 */
$flashes = $session->pullFlashes();
$navActive = static fn (string $prefix) => str_starts_with($currentPath, $prefix) ? ' is-active' : '';
?>
<!doctype html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= isset($title) && $title ? e($title) . ' · ' : '' ?><?= e($appName) ?> — İkinci el bebek ve çocuk ürünleri</title>
    <meta name="description" content="<?= e($description ?? 'KİDGO: çocuğunuzun büyüdüğü eşyaları satın, ihtiyacınız olanı uygun fiyata bulun. İkinci el bebek ve çocuk ürünleri ilan sitesi.') ?>">
    <link rel="icon" type="image/png" href="<?= asset('assets/img/favicon.png') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/app.css') ?>">
    <script src="<?= asset('assets/js/app.js') ?>" defer></script>
</head>
<body>
<a class="skip-link" href="#main">İçeriğe geç</a>
<?php if ($demo): ?>
<div class="demo-banner" role="note">
    <strong>Demo site:</strong> Bu bir portföy projesidir; gerçek alışveriş yapılmaz. Lütfen gerçek kişisel bilgilerini girme.
    <?php if (!$currentUser): ?><a href="<?= url('/giris') ?>">Demo hesabıyla dene →</a><?php endif; ?>
</div>
<?php endif; ?>

<header class="site-header">
    <div class="container header-inner">
        <a class="brand" href="<?= url('/') ?>" aria-label="<?= e($appName) ?> ana sayfa">
            <img src="<?= asset('assets/img/logo-mark.png') ?>" alt="" width="44" height="44">
            <span><?= e($appName) ?></span>
        </a>

        <form class="header-search" action="<?= url('/ilanlar') ?>" method="get" role="search">
            <label class="visually-hidden" for="header-q">İlanlarda ara</label>
            <?= icon('search') ?>
            <input id="header-q" type="search" name="q" placeholder="Bebek arabası, mont, lego…" value="<?= e($_GET['q'] ?? '') ?>">
        </form>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="site-nav" data-nav-toggle>
            <?= icon('menu') ?><span class="visually-hidden">Menü</span>
        </button>

        <nav class="site-nav" id="site-nav" aria-label="Ana menü">
            <a class="nav-link<?= $navActive('/ilanlar') ?>" href="<?= url('/ilanlar') ?>">İlanlar</a>
            <a class="nav-link<?= $navActive('/nasil-calisir') ?>" href="<?= url('/nasil-calisir') ?>">Nasıl çalışır?</a>
            <?php if ($currentUser): ?>
                <a class="nav-link<?= $navActive('/hesabim') ?>" href="<?= url('/hesabim') ?>"><?= icon('user') ?> <?= e($currentUser['first_name']) ?></a>
                <form action="<?= url('/cikis') ?>" method="post" class="inline-form">
                    <?= csrf_field() ?>
                    <button class="nav-link link-button" type="submit"><?= icon('logout') ?> Çıkış</button>
                </form>
            <?php else: ?>
                <a class="nav-link<?= $navActive('/giris') ?>" href="<?= url('/giris') ?>">Giriş yap</a>
            <?php endif; ?>
            <a class="btn btn-primary" href="<?= url('/ilan-ver') ?>"><?= icon('plus') ?> İlan ver</a>
        </nav>
    </div>
    <?php if ($catalog): ?>
    <div class="category-bar">
        <div class="container category-bar-inner">
            <details class="mega" data-mega>
                <summary class="mega-toggle"><?= icon('menu', 'icon icon-sm') ?> Kategoriler</summary>
                <div class="mega-panel">
                    <div class="container mega-grid">
                        <?php foreach ($catalog->tree() as $c): ?>
                            <div class="mega-col">
                                <a class="mega-parent" href="<?= category_url($c) ?>"><span aria-hidden="true"><?= e($c['icon']) ?></span> <?= e($c['name']) ?></a>
                                <ul>
                                    <?php foreach ($c['children'] as $sub): ?>
                                        <li><a href="<?= category_url($sub) ?>"><?= e($sub['name']) ?></a></li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="container mega-footer">
                        <a href="<?= url('/kategoriler') ?>">Tüm kategoriler →</a>
                        <a href="<?= url('/markalar') ?>">Tüm markalar →</a>
                    </div>
                </div>
            </details>
            <nav class="quick-cats" aria-label="Kategoriler">
                <?php foreach ($catalog->tree() as $c): ?>
                    <a href="<?= category_url($c) ?>"<?= str_starts_with($currentPath, '/kategori/' . $c['slug']) ? ' class="is-active"' : '' ?>><span aria-hidden="true"><?= e($c['icon']) ?></span> <?= e($c['name']) ?></a>
                <?php endforeach; ?>
                <a href="<?= url('/markalar') ?>"<?= str_starts_with($currentPath, '/marka') ? ' class="is-active"' : '' ?>>🏷️ Markalar</a>
            </nav>
        </div>
    </div>
    <?php endif; ?>
</header>

<?php if ($flashes): ?>
<div class="container flash-stack" role="status">
    <?php foreach ($flashes as $f): ?>
        <div class="flash flash-<?= e($f['type']) ?>"><?= e($f['message']) ?></div>
    <?php endforeach; ?>
</div>
<?php endif; ?>

<main id="main">
<?= $content ?>
</main>

<footer class="site-footer">
    <div class="container footer-inner">
        <div>
            <a class="brand brand-footer" href="<?= url('/') ?>">
                <img src="<?= asset('assets/img/logo-mark.png') ?>" alt="" width="36" height="36">
                <span><?= e($appName) ?></span>
            </a>
            <p class="muted">Çocuklar hızlı büyür, eşyaları büyümez.<br>Kullanılmayan bebek ve çocuk ürünlerine ikinci bir hayat verin.</p>
        </div>
        <div>
            <h2 class="footer-title">Keşfet</h2>
            <ul class="footer-links">
                <li><a href="<?= url('/ilanlar') ?>">Tüm ilanlar</a></li>
                <li><a href="<?= url('/kategoriler') ?>">Kategoriler</a></li>
                <li><a href="<?= url('/markalar') ?>">Markalar</a></li>
                <li><a href="<?= url('/ilan-ver') ?>">İlan ver</a></li>
                <li><a href="<?= url('/nasil-calisir') ?>">Nasıl çalışır?</a></li>
            </ul>
        </div>
        <div>
            <h2 class="footer-title">Hesap</h2>
            <ul class="footer-links">
                <?php if ($currentUser): ?>
                    <li><a href="<?= url('/hesabim') ?>">İlanlarım</a></li>
                    <li><a href="<?= url('/hesabim/favoriler') ?>">Favorilerim</a></li>
                    <li><a href="<?= url('/hesabim/profil') ?>">Profilim</a></li>
                <?php else: ?>
                    <li><a href="<?= url('/giris') ?>">Giriş yap</a></li>
                    <li><a href="<?= url('/kayit') ?>">Üye ol</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </div>
    <div class="container footer-bottom muted">© <?= date('Y') ?> <?= e($appName) ?> · Bitirme projesi olarak başladı, sevgiyle geliştirildi.</div>
</footer>
</body>
</html>
