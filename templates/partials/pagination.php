<?php
/** @var int $page  @var int $pages  @var array $query  @var string $basePath */
if ($pages <= 1) {
    return;
}
$link = static fn (int $p) => url($basePath ?? '/ilanlar', $query + ['sayfa' => $p > 1 ? $p : null]);
$window = array_unique(array_filter([1, $page - 1, $page, $page + 1, $pages], static fn ($p) => $p >= 1 && $p <= $pages));
sort($window);
?>
<nav class="pagination" aria-label="Sayfalar">
    <?php if ($page > 1): ?><a href="<?= $link($page - 1) ?>" rel="prev">‹ Önceki</a><?php endif; ?>
    <?php $prev = 0; foreach ($window as $p): ?>
        <?php if ($p - $prev > 1): ?><span class="pagination-gap">…</span><?php endif; ?>
        <?php if ($p === $page): ?>
            <span class="is-current" aria-current="page"><?= $p ?></span>
        <?php else: ?>
            <a href="<?= $link($p) ?>"><?= $p ?></a>
        <?php endif; ?>
    <?php $prev = $p; endforeach; ?>
    <?php if ($page < $pages): ?><a href="<?= $link($page + 1) ?>" rel="next">Sonraki ›</a><?php endif; ?>
</nav>
