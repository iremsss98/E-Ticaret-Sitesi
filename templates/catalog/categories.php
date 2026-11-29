<?php /** @var array $tree */ ?>
<section class="container section">
    <nav class="breadcrumbs" aria-label="Konum"><a href="<?= url('/') ?>">Ana sayfa</a> › <span aria-current="page">Kategoriler</span></nav>
    <div class="page-head">
        <div>
            <h1>Tüm kategoriler</h1>
            <p class="muted"><?= count($tree) ?> ana kategori, <?= array_sum(array_map(static fn ($c) => count($c['children']), $tree)) ?> alt kategori</p>
        </div>
    </div>

    <div class="category-directory">
        <?php foreach ($tree as $c): ?>
            <section class="directory-card" aria-labelledby="cat-<?= (int) $c['id'] ?>">
                <a class="directory-head" href="<?= category_url($c) ?>">
                    <span class="page-icon" aria-hidden="true"><?= e($c['icon']) ?></span>
                    <span>
                        <h2 id="cat-<?= (int) $c['id'] ?>"><?= e($c['name']) ?></h2>
                        <span class="muted small"><?= (int) $c['total_count'] ?> ilan</span>
                    </span>
                </a>
                <?php if ($c['description']): ?><p class="muted small"><?= e($c['description']) ?></p><?php endif; ?>
                <ul class="directory-list">
                    <?php foreach ($c['children'] as $sub): ?>
                        <li>
                            <a href="<?= category_url($sub) ?>"><?= e($sub['name']) ?></a>
                            <span class="count<?= $sub['listing_count'] === 0 ? ' is-empty' : '' ?>"><?= (int) $sub['listing_count'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
    </div>
</section>
