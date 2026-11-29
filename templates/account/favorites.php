<?php /** @var array $items  @var string $tab */ ?>
<section class="container section">
    <?= $view->partial('account/_nav', ['tab' => $tab]) ?>

    <?php if (!$items): ?>
        <div class="empty-state">
            <p class="empty-emoji" aria-hidden="true">💛</p>
            <h2>Favori ilanın yok</h2>
            <p class="muted">Beğendiğin ilanlarda “Favorilere ekle”ye basarak onları burada toplayabilirsin.</p>
            <a class="btn btn-primary" href="<?= url('/ilanlar') ?>">İlanlara göz at</a>
        </div>
    <?php else: ?>
        <div class="listing-grid">
            <?php foreach ($items as $item): ?>
                <?= $view->partial('partials/listing-card', ['item' => $item]) ?>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>
