<?php
/** @var array $listing  @var array $images  @var bool $isOwner  @var bool $isFavorite  @var array $similar  @var ?array $currentUser */
$id = (int) $listing['id'];
$sold = $listing['status'] === 'sold';
$back = '/ilan/' . $id;
?>
<section class="container section">
    <nav class="breadcrumbs" aria-label="Konum">
        <a href="<?= url('/') ?>">Ana sayfa</a> ›
        <?php if ($listing['parent_category_slug']): ?>
            <a href="<?= url('/kategori/' . $listing['parent_category_slug']) ?>"><?= e($listing['parent_category_name']) ?></a> ›
        <?php endif; ?>
        <a href="<?= url('/kategori/' . $listing['category_slug']) ?>"><?= e($listing['category_name']) ?></a> ›
        <span aria-current="page"><?= e($listing['title']) ?></span>
    </nav>

    <div class="detail">
        <div class="gallery" data-gallery>
            <div class="detail-media<?= $sold ? ' is-sold' : '' ?>">
                <?php if ($images): ?>
                    <img src="<?= asset($images[0]['path']) ?>" alt="<?= e($listing['title']) ?> — 1. fotoğraf" data-gallery-main>
                    <?php if (count($images) > 1): ?>
                        <button class="gallery-nav gallery-prev" type="button" data-gallery-prev aria-label="Önceki fotoğraf">‹</button>
                        <button class="gallery-nav gallery-next" type="button" data-gallery-next aria-label="Sonraki fotoğraf">›</button>
                        <span class="gallery-counter" data-gallery-counter>1 / <?= count($images) ?></span>
                    <?php endif; ?>
                <?php else: ?>
                    <span class="card-placeholder" aria-hidden="true">🧸</span>
                <?php endif; ?>
                <?php if ($sold): ?><span class="badge badge-sold badge-lg">Satıldı</span><?php endif; ?>
            </div>
            <?php if (count($images) > 1): ?>
                <ul class="gallery-thumbs" aria-label="Fotoğraflar">
                    <?php foreach ($images as $i => $img): ?>
                        <li>
                            <a href="<?= asset($img['path']) ?>" data-gallery-thumb data-index="<?= $i ?>"<?= $i === 0 ? ' aria-current="true"' : '' ?> aria-label="<?= $i + 1 ?>. fotoğrafı göster">
                                <img src="<?= asset($img['path']) ?>" alt="" loading="lazy">
                            </a>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>

        <div class="detail-info">
            <h1><?= e($listing['title']) ?></h1>
            <p class="detail-price"><?= e(format_price($listing['price'])) ?></p>

            <ul class="tags">
                <li><a href="<?= url('/kategori/' . $listing['category_slug']) ?>"><?= e($listing['category_name']) ?></a></li>
                <li><?= e(condition_label($listing['condition'])) ?></li>
                <?php if ($listing['age_range_label']): ?><li><?= e($listing['age_range_label']) ?></li><?php endif; ?>
                <?php if ($listing['brand_name']): ?><li><a href="<?= url('/marka/' . $listing['brand_slug']) ?>"><?= e($listing['brand_name']) ?></a></li><?php endif; ?>
                <li><?= icon('pin', 'icon icon-sm') ?> <?= e($listing['city']) ?></li>
            </ul>

            <div class="detail-description">
                <h2>Açıklama</h2>
                <p><?= nl2br(e($listing['description'])) ?></p>
                <p class="muted small">İlan no: <?= $id ?> · <?= e(time_ago($listing['created_at'])) ?> yayınlandı</p>
            </div>

            <?php if ($isOwner): ?>
                <div class="panel">
                    <h2>Bu ilan senin</h2>
                    <div class="button-row">
                        <a class="btn btn-ghost" href="<?= url("/ilan/{$id}/duzenle") ?>"><?= icon('edit') ?> Düzenle</a>
                        <form action="<?= url("/ilan/{$id}/durum") ?>" method="post">
                            <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                            <button class="btn btn-ghost" type="submit"><?= icon('check') ?> <?= $sold ? 'Tekrar yayınla' : 'Satıldı olarak işaretle' ?></button>
                        </form>
                        <form action="<?= url("/ilan/{$id}/sil") ?>" method="post" data-confirm="Bu ilanı silmek istediğine emin misin? Bu işlem geri alınamaz.">
                            <?= csrf_field() ?>
                            <button class="btn btn-danger" type="submit"><?= icon('trash') ?> Sil</button>
                        </form>
                    </div>
                </div>
            <?php else: ?>
                <div class="panel seller">
                    <div class="seller-head">
                        <span class="avatar" aria-hidden="true"><?= e(mb_substr($listing['seller_first_name'], 0, 1)) ?></span>
                        <div>
                            <p class="seller-name"><?= e($listing['seller_first_name'] . ' ' . mb_substr($listing['seller_last_name'], 0, 1) . '.') ?></p>
                            <p class="muted small">Üyelik: <?= e(month_year($listing['seller_since'])) ?></p>
                        </div>
                    </div>
                    <?php if ($sold): ?>
                        <p class="muted">Bu ürün satıldı.</p>
                    <?php elseif ($currentUser): ?>
                        <a class="btn btn-primary btn-block" href="tel:<?= e(preg_replace('/[^\d+]/', '', $listing['seller_phone'])) ?>"><?= icon('phone') ?> <?= e($listing['seller_phone']) ?></a>
                        <a class="btn btn-ghost btn-block" href="mailto:<?= e($listing['seller_email']) ?>?subject=<?= rawurlencode('KİDGO: ' . $listing['title']) ?>"><?= icon('mail') ?> E-posta gönder</a>
                    <?php else: ?>
                        <a class="btn btn-primary btn-block" href="<?= url('/giris', ['devam' => $back]) ?>">İletişim bilgilerini görmek için giriş yap</a>
                    <?php endif; ?>
                    <form action="<?= url("/ilan/{$id}/favori") ?>" method="post">
                        <?= csrf_field() ?><input type="hidden" name="back" value="<?= e($back) ?>">
                        <button class="btn btn-ghost btn-block<?= $isFavorite ? ' is-favorite' : '' ?>" type="submit" aria-pressed="<?= $isFavorite ? 'true' : 'false' ?>">
                            <?= icon('heart') ?> <?= $isFavorite ? 'Favorilerde' : 'Favorilere ekle' ?>
                        </button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php if ($similar): ?>
<section class="container section">
    <div class="section-head"><h2>Benzer ilanlar</h2></div>
    <div class="listing-grid">
        <?php foreach ($similar as $item): ?>
            <?= $view->partial('partials/listing-card', ['item' => $item]) ?>
        <?php endforeach; ?>
    </div>
</section>
<?php endif; ?>
