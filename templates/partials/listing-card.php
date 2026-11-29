<?php /** @var array $item */ ?>
<article class="card listing-card<?= $item['status'] === 'sold' ? ' is-sold' : '' ?>">
    <a class="card-media" href="<?= url('/ilan/' . (int) $item['id']) ?>">
        <?php if ($item['image_path']): ?>
            <img src="<?= asset($item['image_path']) ?>" alt="" loading="lazy">
        <?php else: ?>
            <span class="card-placeholder" aria-hidden="true">🧸</span>
        <?php endif; ?>
        <?php if ($item['status'] === 'sold'): ?><span class="badge badge-sold">Satıldı</span><?php endif; ?>
        <?php if ((int) ($item['image_count'] ?? 0) > 1): ?><span class="photo-count" aria-label="<?= (int) $item['image_count'] ?> fotoğraf"><?= icon('camera', 'icon icon-sm') ?> <?= (int) $item['image_count'] ?></span><?php endif; ?>
    </a>
    <div class="card-body">
        <p class="card-price"><?= e(format_price($item['price'])) ?></p>
        <h3 class="card-title"><a href="<?= url('/ilan/' . (int) $item['id']) ?>"><?= e($item['title']) ?></a></h3>
        <p class="card-meta">
            <span><?= icon('pin', 'icon icon-sm') ?> <?= e($item['city']) ?></span>
            <span><?= e(time_ago($item['created_at'])) ?></span>
        </p>
    </div>
</article>
