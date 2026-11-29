<?php /** @var array $latest  @var array $popularBrands  @var \App\Repositories\CatalogRepository $catalog */ ?>
<section class="hero">
    <div class="container hero-inner">
        <div class="hero-text">
            <p class="eyebrow">İkinci el bebek & çocuk ürünleri</p>
            <h1>Küçüldü mü? <span class="highlight">Başka bir minik</span> sevinsin.</h1>
            <p class="lead">Çocuğunuzun büyüdüğü kıyafetleri, oyuncakları ve eşyaları birkaç dakikada ilana koyun; ihtiyacınız olanı yakınınızdaki ailelerden uygun fiyata bulun.</p>
            <form class="hero-search" action="<?= url('/ilanlar') ?>" method="get" role="search">
                <label class="visually-hidden" for="hero-q">Ne arıyorsunuz?</label>
                <input id="hero-q" type="search" name="q" placeholder="Ne arıyorsunuz?">
                <button class="btn btn-primary" type="submit"><?= icon('search') ?> Ara</button>
            </form>
            <p class="hero-cta muted">Satacak bir şeyiniz mi var? <a href="<?= url('/ilan-ver') ?>">Ücretsiz ilan verin →</a></p>
        </div>
        <div class="hero-art" aria-hidden="true">
            <img src="<?= asset('assets/img/logo.png') ?>" alt="">
        </div>
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <h2>Kategoriler</h2>
        <a href="<?= url('/kategoriler') ?>">Tüm kategoriler →</a>
    </div>
    <div class="category-grid">
        <?php foreach ($catalog->tree() as $c): ?>
            <a class="category-tile" href="<?= category_url($c) ?>">
                <span class="category-icon" aria-hidden="true"><?= e($c['icon']) ?></span>
                <span class="category-name"><?= e($c['name']) ?></span>
                <span class="category-count"><?= (int) $c['total_count'] ?> ilan</span>
            </a>
        <?php endforeach; ?>
    </div>
</section>

<section class="section container">
    <div class="section-head">
        <h2>Son eklenen ilanlar</h2>
        <a href="<?= url('/ilanlar') ?>">Tümünü gör →</a>
    </div>
    <?php if ($latest): ?>
        <div class="listing-grid">
            <?php foreach ($latest as $item): ?>
                <?= $view->partial('partials/listing-card', ['item' => $item]) ?>
            <?php endforeach; ?>
        </div>
    <?php else: ?>
        <p class="muted">Henüz ilan yok. <a href="<?= url('/ilan-ver') ?>">İlk ilanı siz verin!</a></p>
    <?php endif; ?>
</section>

<?php if ($popularBrands): ?>
<section class="section container">
    <div class="section-head">
        <h2>Popüler markalar</h2>
        <a href="<?= url('/markalar') ?>">Tüm markalar →</a>
    </div>
    <div class="brand-strip">
        <?php foreach ($popularBrands as $b): ?>
            <a class="brand-pill" href="<?= brand_url($b) ?>">
                <span class="brand-mark brand-mark-sm" aria-hidden="true"><?= e(mb_substr($b['name'], 0, 1)) ?></span>
                <?= e($b['name']) ?> <span class="chip-count"><?= (int) $b['listing_count'] ?></span>
            </a>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>

<section class="section container">
    <div class="features">
        <div class="feature">
            <?= icon('recycle', 'icon icon-lg') ?>
            <h3>Sürdürülebilir</h3>
            <p class="muted">Kısa süre kullanılan ürünler çöpe değil, yeni bir eve gitsin.</p>
        </div>
        <div class="feature">
            <?= icon('chat', 'icon icon-lg') ?>
            <h3>Aracısız</h3>
            <p class="muted">Satıcıyla doğrudan iletişime geçin, komisyon yok.</p>
        </div>
        <div class="feature">
            <?= icon('shield', 'icon icon-lg') ?>
            <h3>Güvenli</h3>
            <p class="muted">İletişim bilgileri yalnızca üyelere gösterilir.</p>
        </div>
    </div>
</section>
