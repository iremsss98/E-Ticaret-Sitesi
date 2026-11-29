<?php
/**
 * İlan listesi: /ilanlar, /kategori/{slug}, /marka/{slug}
 *
 * @var string $title  @var array $items  @var int $total  @var int $page  @var int $pages
 * @var string $basePath  @var array $query
 * @var ?array $category  @var ?array $parent  @var ?array $brand
 * @var bool $categoryInPath  @var bool $brandInPath
 * @var array $subcategories  @var array $brandOptions  @var array $brandCategories
 * @var \App\Repositories\CatalogRepository $catalog
 */
$sorts = ['yeni' => 'En yeni', 'ucuz' => 'En düşük fiyat', 'pahali' => 'En yüksek fiyat'];
$activeFilters = array_filter($query, static fn ($v, $k) => $v !== null && $v !== '' && $k !== 'sirala', ARRAY_FILTER_USE_BOTH);
$top = $parent ?? $category;               // başlıkta gösterilecek ana kategori
$withoutCategory = array_diff_key($query, ['kategori' => 1]);
// Alt kategori bağlantıları marka sayfasında markayı korur.
$subLink = static fn (array $c) => $brandInPath
    ? brand_url($brand, ['kategori' => $c['slug']] + $withoutCategory)
    : category_url($c, $withoutCategory);
?>
<section class="container section">
    <?php if ($category || $brand): ?>
    <nav class="breadcrumbs" aria-label="Konum">
        <a href="<?= url('/') ?>">Ana sayfa</a> ›
        <?php if ($brandInPath): ?>
            <a href="<?= url('/markalar') ?>">Markalar</a> ›
            <?php if ($category): ?><a href="<?= brand_url($brand) ?>"><?= e($brand['name']) ?></a> › <span aria-current="page"><?= e($category['name']) ?></span>
            <?php else: ?><span aria-current="page"><?= e($brand['name']) ?></span><?php endif; ?>
        <?php else: ?>
            <a href="<?= url('/kategoriler') ?>">Kategoriler</a> ›
            <?php if ($parent): ?><a href="<?= category_url($parent) ?>"><?= e($parent['name']) ?></a> › <?php endif; ?>
            <span aria-current="page"><?= e($category['name'] ?? $brand['name']) ?></span>
        <?php endif; ?>
    </nav>
    <?php endif; ?>

    <div class="page-head">
        <div class="page-head-title">
            <?php if ($brandInPath): ?>
                <span class="brand-mark brand-mark-lg" aria-hidden="true"><?= e(mb_substr($brand['name'], 0, 1)) ?></span>
            <?php elseif ($top && $top['icon']): ?>
                <span class="page-icon" aria-hidden="true"><?= e($top['icon']) ?></span>
            <?php endif; ?>
            <div>
                <h1><?= e($title) ?></h1>
                <p class="muted">
                    <?= (int) $total ?> ilan bulundu
                    <?php if ($category && !$parent && $category['description']): ?> · <?= e($category['description']) ?><?php endif; ?>
                </p>
            </div>
        </div>
        <form class="sort-form" action="<?= url($basePath) ?>" method="get">
            <?php foreach ($query as $k => $v): if ($k !== 'sirala' && $v !== null && $v !== ''): ?>
                <input type="hidden" name="<?= e($k) ?>" value="<?= e($v) ?>">
            <?php endif; endforeach; ?>
            <label for="sirala">Sırala</label>
            <select id="sirala" name="sirala" data-autosubmit>
                <?php foreach ($sorts as $k => $label): ?>
                    <option value="<?= e($k) ?>"<?= ($query['sirala'] ?? 'yeni') === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                <?php endforeach; ?>
            </select>
            <noscript><button class="btn btn-small" type="submit">Uygula</button></noscript>
        </form>
    </div>

    <?php if ($subcategories): ?>
        <nav class="chips" aria-label="<?= e($top['name']) ?> alt kategorileri">
            <a class="chip<?= $category['id'] === $top['id'] ? ' is-active' : '' ?>" href="<?= $brandInPath ? brand_url($brand, ['kategori' => $top['slug']] + $withoutCategory) : category_url($top, $withoutCategory) ?>">
                Tümü <span class="chip-count"><?= (int) $top['total_count'] ?></span>
            </a>
            <?php foreach ($subcategories as $sub): ?>
                <a class="chip<?= $category && $category['id'] === $sub['id'] ? ' is-active' : '' ?><?= $sub['listing_count'] === 0 ? ' is-empty' : '' ?>" href="<?= $subLink($sub) ?>"<?= $category && $category['id'] === $sub['id'] ? ' aria-current="page"' : '' ?>>
                    <?= e($sub['name']) ?> <span class="chip-count"><?= (int) $sub['listing_count'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php elseif ($brandCategories && !$category): ?>
        <nav class="chips" aria-label="<?= e($brand['name']) ?> kategorileri">
            <?php foreach ($brandCategories as $c): ?>
                <a class="chip" href="<?= brand_url($brand, ['kategori' => $c['slug']] + $withoutCategory) ?>">
                    <span aria-hidden="true"><?= e($c['icon']) ?></span> <?= e($c['name']) ?> <span class="chip-count"><?= (int) $c['brand_count'] ?></span>
                </a>
            <?php endforeach; ?>
        </nav>
    <?php endif; ?>

    <div class="browse">
        <details class="filters" open data-filters>
            <summary><?= icon('filter') ?> Filtreler<?= $activeFilters ? ' (' . count($activeFilters) . ')' : '' ?></summary>
            <form action="<?= url($basePath) ?>" method="get" class="filter-form">
                <?php if (($query['sirala'] ?? null) !== null): ?><input type="hidden" name="sirala" value="<?= e($query['sirala']) ?>"><?php endif; ?>

                <div class="field">
                    <label for="f-q">Kelime</label>
                    <input id="f-q" type="search" name="q" value="<?= e($query['q']) ?>" placeholder="ör. puset">
                </div>

                <?php if (!$categoryInPath): ?>
                <div class="field">
                    <label for="f-kategori">Kategori</label>
                    <select id="f-kategori" name="kategori">
                        <option value="">Tümü</option>
                        <?php foreach ($catalog->tree() as $c): ?>
                            <optgroup label="<?= e($c['name']) ?>">
                                <option value="<?= e($c['slug']) ?>"<?= ($query['kategori'] ?? '') === $c['slug'] ? ' selected' : '' ?>>Tüm <?= e($c['name']) ?> (<?= (int) $c['total_count'] ?>)</option>
                                <?php foreach ($c['children'] as $sub): ?>
                                    <option value="<?= e($sub['slug']) ?>"<?= ($query['kategori'] ?? '') === $sub['slug'] ? ' selected' : '' ?>><?= e($sub['name']) ?> (<?= (int) $sub['listing_count'] ?>)</option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endforeach; ?>
                    </select>
                </div>
                <?php endif; ?>

                <?php if (!$brandInPath): ?>
                <div class="field">
                    <label for="f-marka">Marka</label>
                    <select id="f-marka" name="marka">
                        <option value="">Tümü</option>
                        <?php foreach ($brandOptions as $b): ?>
                            <option value="<?= e($b['slug']) ?>"<?= ($query['marka'] ?? '') === $b['slug'] ? ' selected' : '' ?>><?= e($b['name']) ?> (<?= (int) $b['listing_count'] ?>)</option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (!$brandOptions): ?><p class="hint">Bu kategoride markalı ilan yok.</p><?php endif; ?>
                </div>
                <?php endif; ?>

                <div class="field">
                    <label for="f-yas">Yaş aralığı</label>
                    <select id="f-yas" name="yas">
                        <option value="">Tümü</option>
                        <?php foreach ($catalog->ageRanges() as $a): ?>
                            <option value="<?= (int) $a['id'] ?>"<?= (int) ($query['yas'] ?? 0) === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="field">
                    <label for="f-durum">Durum</label>
                    <select id="f-durum" name="durum">
                        <option value="">Tümü</option>
                        <?php foreach (LISTING_CONDITIONS as $k => $label): ?>
                            <option value="<?= e($k) ?>"<?= ($query['durum'] ?? '') === $k ? ' selected' : '' ?>><?= e($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <fieldset class="field">
                    <legend>Fiyat (TL)</legend>
                    <div class="price-range">
                        <input type="number" name="min" min="0" inputmode="numeric" placeholder="En az" value="<?= e($query['min'] ?? '') ?>" aria-label="En düşük fiyat">
                        <span aria-hidden="true">–</span>
                        <input type="number" name="max" min="0" inputmode="numeric" placeholder="En çok" value="<?= e($query['max'] ?? '') ?>" aria-label="En yüksek fiyat">
                    </div>
                </fieldset>
                <button class="btn btn-primary btn-block" type="submit">Filtrele</button>
                <?php if ($activeFilters): ?>
                    <a class="btn btn-ghost btn-block" href="<?= url($basePath) ?>">Filtreleri temizle</a>
                <?php endif; ?>
            </form>
        </details>

        <div class="browse-results">
            <?php if ($items): ?>
                <div class="listing-grid">
                    <?php foreach ($items as $item): ?>
                        <?= $view->partial('partials/listing-card', ['item' => $item]) ?>
                    <?php endforeach; ?>
                </div>
                <?= $view->partial('partials/pagination', compact('page', 'pages', 'query', 'basePath')) ?>
            <?php else: ?>
                <div class="empty-state">
                    <p class="empty-emoji" aria-hidden="true"><?= e($top['icon'] ?? '🔍') ?: '🔍' ?></p>
                    <h2><?= $activeFilters || $category || $brand ? 'Burada henüz ilan yok' : 'Aradığınız kriterlere uygun ilan yok' ?></h2>
                    <p class="muted">
                        <?php if ($activeFilters): ?>Filtreleri gevşetmeyi ya da farklı bir kelimeyle aramayı deneyin.
                        <?php else: ?>Bu bölümdeki ilk ilanı siz verin; ilgilenen aileler sizi bulsun.<?php endif; ?>
                    </p>
                    <div class="button-row button-row-center">
                        <a class="btn btn-primary" href="<?= url('/ilan-ver') ?>"><?= icon('plus') ?> İlan ver</a>
                        <a class="btn btn-ghost" href="<?= url('/ilanlar') ?>">Tüm ilanlar</a>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
