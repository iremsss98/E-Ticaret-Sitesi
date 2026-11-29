<?php /** @var array $groups  @var array $popular  @var int $total */ ?>
<section class="container section">
    <nav class="breadcrumbs" aria-label="Konum"><a href="<?= url('/') ?>">Ana sayfa</a> › <span aria-current="page">Markalar</span></nav>
    <div class="page-head">
        <div>
            <h1>Markalar</h1>
            <p class="muted"><?= (int) $total ?> bebek ve çocuk markası</p>
        </div>
        <div class="brand-search">
            <label class="visually-hidden" for="brand-filter">Marka ara</label>
            <?= icon('search') ?>
            <input id="brand-filter" type="search" placeholder="Marka ara…" autocomplete="off" data-brand-filter>
        </div>
    </div>

    <?php if ($popular): ?>
        <h2 class="section-subtitle">Popüler markalar</h2>
        <div class="brand-grid">
            <?php foreach ($popular as $b): ?>
                <a class="brand-tile" href="<?= brand_url($b) ?>">
                    <span class="brand-mark" aria-hidden="true"><?= e(mb_substr($b['name'], 0, 1)) ?></span>
                    <span class="brand-tile-name"><?= e($b['name']) ?></span>
                    <span class="muted small"><?= (int) $b['listing_count'] ?> ilan</span>
                </a>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <h2 class="section-subtitle">A'dan Z'ye</h2>
    <nav class="letter-nav" aria-label="Harfler">
        <?php foreach (array_keys($groups) as $letter): ?>
            <a href="#harf-<?= e(rawurlencode((string) $letter)) ?>"><?= e($letter) ?></a>
        <?php endforeach; ?>
    </nav>
    <div class="brand-directory">
        <?php foreach ($groups as $letter => $brands): ?>
            <section class="letter-group" id="harf-<?= e(rawurlencode((string) $letter)) ?>" data-letter-group>
                <h3 class="letter"><?= e($letter) ?></h3>
                <ul>
                    <?php foreach ($brands as $b): ?>
                        <li data-brand-name="<?= e(mb_strtolower($b['name'])) ?>">
                            <a href="<?= brand_url($b) ?>"><?= e($b['name']) ?></a>
                            <span class="count<?= $b['listing_count'] === 0 ? ' is-empty' : '' ?>"><?= (int) $b['listing_count'] ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php endforeach; ?>
    </div>
    <p class="muted" hidden data-brand-empty>Bu isimde bir marka bulunamadı.</p>
</section>
