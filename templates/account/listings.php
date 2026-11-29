<?php /** @var array $items  @var string $tab */ ?>
<section class="container section">
    <?= $view->partial('account/_nav', ['tab' => $tab]) ?>

    <?php if (!$items): ?>
        <div class="empty-state">
            <p class="empty-emoji" aria-hidden="true">📦</p>
            <h2>Henüz ilanın yok</h2>
            <p class="muted">Çocuğunun kullanmadığı eşyaları birkaç dakikada ilana koyabilirsin.</p>
            <a class="btn btn-primary" href="<?= url('/ilan-ver') ?>"><?= icon('plus') ?> İlk ilanını ver</a>
        </div>
    <?php else: ?>
        <div class="section-head">
            <h2><?= count($items) ?> ilan</h2>
            <a class="btn btn-primary btn-small" href="<?= url('/ilan-ver') ?>"><?= icon('plus') ?> Yeni ilan</a>
        </div>
        <ul class="manage-list">
            <?php foreach ($items as $item): $id = (int) $item['id']; $sold = $item['status'] === 'sold'; ?>
                <li class="manage-item<?= $sold ? ' is-sold' : '' ?>">
                    <a class="manage-thumb" href="<?= url("/ilan/{$id}") ?>">
                        <?php if ($item['image_path']): ?><img src="<?= asset($item['image_path']) ?>" alt="" loading="lazy"><?php endif; ?>
                    </a>
                    <div class="manage-info">
                        <a class="manage-title" href="<?= url("/ilan/{$id}") ?>"><?= e($item['title']) ?></a>
                        <p class="muted small">
                            <?= e(format_price($item['price'])) ?> · <?= e($item['category_name']) ?> · <?= e(time_ago($item['created_at'])) ?>
                        </p>
                        <span class="badge <?= $sold ? 'badge-sold' : 'badge-active' ?>"><?= $sold ? 'Satıldı' : 'Yayında' ?></span>
                    </div>
                    <div class="manage-actions">
                        <a class="btn btn-ghost btn-small" href="<?= url("/ilan/{$id}/duzenle") ?>"><?= icon('edit') ?> Düzenle</a>
                        <form action="<?= url("/ilan/{$id}/durum") ?>" method="post">
                            <?= csrf_field() ?><input type="hidden" name="back" value="/hesabim">
                            <button class="btn btn-ghost btn-small" type="submit"><?= icon('check') ?> <?= $sold ? 'Yayınla' : 'Satıldı' ?></button>
                        </form>
                        <form action="<?= url("/ilan/{$id}/sil") ?>" method="post" data-confirm="“<?= e($item['title']) ?>” ilanını silmek istediğine emin misin?">
                            <?= csrf_field() ?>
                            <button class="btn btn-ghost btn-small btn-danger-text" type="submit"><?= icon('trash') ?> Sil</button>
                        </form>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
