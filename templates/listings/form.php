<?php
/**
 * @var ?array $listing  @var array $images  @var array $old  @var array $errors
 * @var int $maxImages  @var int $maxFileBytes  @var int $maxPostBytes
 * @var \App\Repositories\CatalogRepository $catalog
 */
$action = $listing ? url('/ilan/' . (int) $listing['id'] . '/duzenle') : url('/ilan-ver');
$o = static fn (string $k) => (string) ($old[$k] ?? '');
$sel = static fn (string $k, $v) => $o($k) === (string) $v ? ' selected' : '';
?>
<section class="container narrow section">
    <h1><?= $listing ? 'İlanı düzenle' : 'Ücretsiz ilan ver' ?></h1>
    <p class="muted">Net bir fotoğraf ve dürüst bir açıklama, ilanının daha hızlı satılmasını sağlar.</p>

    <?php if ($errors): ?>
        <div class="flash flash-error" role="alert">Lütfen işaretli alanları kontrol et.</div>
    <?php endif; ?>

    <form class="form card-form" action="<?= $action ?>" method="post" enctype="multipart/form-data" novalidate>
        <?= csrf_field() ?>

        <fieldset class="field photos" data-photos
                  data-max="<?= (int) $maxImages ?>" data-max-file="<?= (int) $maxFileBytes ?>" data-max-total="<?= (int) $maxPostBytes ?>">
            <legend>Fotoğraflar <span class="optional">(en fazla <?= (int) $maxImages ?>; kapak fotoğrafı listelerde görünür)</span></legend>

            <?php if ($images): ?>
                <ul class="photo-grid" aria-label="Mevcut fotoğraflar">
                    <?php foreach ($images as $i => $img): ?>
                        <li class="photo-item" data-existing-photo>
                            <img src="<?= asset($img['path']) ?>" alt="<?= $i + 1 ?>. fotoğraf">
                            <div class="photo-actions">
                                <label><input type="radio" name="cover" value="<?= (int) $img['id'] ?>"<?= $i === 0 ? ' checked' : '' ?>> Kapak</label>
                                <label class="photo-delete"><input type="checkbox" name="delete_images[]" value="<?= (int) $img['id'] ?>" data-delete-photo> Sil</label>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>

            <div class="image-picker">
                <label class="picker-button btn btn-ghost" for="images"><?= icon('plus') ?> <?= $images ? 'Fotoğraf ekle' : 'Fotoğraf seç' ?></label>
                <input class="visually-hidden-file" id="images" type="file" name="images[]" multiple
                       accept="image/jpeg,image/png,image/gif,image/webp"<?= invalid_attr($errors, 'images') ?>>
                <p class="hint">
                    JPG, PNG, GIF veya WEBP · fotoğraf başına en fazla <?= e(round($maxFileBytes / 1048576, 1)) ?> MB.
                    Birden fazla fotoğrafı aynı anda seçebilirsin<?= $images ? '' : '; ilk seçtiğin kapak olur' ?>.
                </p>
                <ul class="photo-grid" data-new-photos aria-live="polite"></ul>
                <p class="field-error" data-photo-error role="alert" hidden></p>
            </div>
            <?= field_error($errors, 'images') ?>
        </fieldset>

        <div class="field">
            <label for="title">Başlık</label>
            <input id="title" name="title" maxlength="120" required placeholder="ör. Travel sistem bebek arabası" value="<?= e($o('title')) ?>"<?= invalid_attr($errors, 'title') ?>>
            <?= field_error($errors, 'title') ?>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="category_id">Kategori</label>
                <select id="category_id" name="category_id" required<?= invalid_attr($errors, 'category_id') ?>>
                    <option value="">Seçin</option>
                    <?php foreach ($catalog->tree() as $c): ?>
                        <?php if (!$c['children']): ?>
                            <option value="<?= (int) $c['id'] ?>"<?= $sel('category_id', $c['id']) ?>><?= e($c['name']) ?></option>
                        <?php else: ?>
                            <optgroup label="<?= e($c['icon'] . ' ' . $c['name']) ?>">
                                <?php foreach ($c['children'] as $sub): ?>
                                    <option value="<?= (int) $sub['id'] ?>"<?= $sel('category_id', $sub['id']) ?>><?= e($sub['name']) ?></option>
                                <?php endforeach; ?>
                            </optgroup>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'category_id') ?>
            </div>
            <div class="field">
                <label for="brand_id">Marka <span class="optional">(isteğe bağlı)</span></label>
                <select id="brand_id" name="brand_id"<?= invalid_attr($errors, 'brand_id') ?>>
                    <option value="">Belirtilmemiş</option>
                    <?php foreach ($catalog->brands() as $b): ?>
                        <option value="<?= (int) $b['id'] ?>"<?= $sel('brand_id', $b['id']) ?>><?= e($b['name']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'brand_id') ?>
            </div>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="age_range_id">Yaş aralığı <span class="optional">(isteğe bağlı)</span></label>
                <select id="age_range_id" name="age_range_id"<?= invalid_attr($errors, 'age_range_id') ?>>
                    <option value="">Belirtilmemiş</option>
                    <?php foreach ($catalog->ageRanges() as $a): ?>
                        <option value="<?= (int) $a['id'] ?>"<?= $sel('age_range_id', $a['id']) ?>><?= e($a['label']) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'age_range_id') ?>
            </div>
            <div class="field">
                <label for="condition">Durumu</label>
                <select id="condition" name="condition" required<?= invalid_attr($errors, 'condition') ?>>
                    <?php foreach (LISTING_CONDITIONS as $k => $label): ?>
                        <option value="<?= e($k) ?>"<?= $sel('condition', $k) ?>><?= e($label) ?></option>
                    <?php endforeach; ?>
                </select>
                <?= field_error($errors, 'condition') ?>
            </div>
        </div>

        <div class="field">
            <label for="description">Açıklama</label>
            <textarea id="description" name="description" rows="6" maxlength="3000" required placeholder="Ne kadar kullanıldı? Kusuru var mı? Teslimat nasıl olacak?"<?= invalid_attr($errors, 'description') ?>><?= e($o('description')) ?></textarea>
            <?= field_error($errors, 'description') ?>
        </div>

        <div class="field-row">
            <div class="field">
                <label for="price">Fiyat (TL)</label>
                <input id="price" name="price" inputmode="numeric" pattern="[0-9.]*" required placeholder="ör. 750" value="<?= e($o('price')) ?>"<?= invalid_attr($errors, 'price') ?>>
                <?= field_error($errors, 'price') ?>
            </div>
            <div class="field">
                <label for="city">Şehir</label>
                <input id="city" name="city" list="cities" maxlength="60" required autocomplete="address-level1" value="<?= e($o('city')) ?>"<?= invalid_attr($errors, 'city') ?>>
                <datalist id="cities"><?php foreach (TR_CITIES as $city): ?><option value="<?= e($city) ?>"><?php endforeach; ?></datalist>
                <?= field_error($errors, 'city') ?>
            </div>
        </div>

        <div class="button-row">
            <button class="btn btn-primary" type="submit"><?= $listing ? 'Değişiklikleri kaydet' : 'İlanı yayınla' ?></button>
            <a class="btn btn-ghost" href="<?= $listing ? url('/ilan/' . (int) $listing['id']) : url('/hesabim') ?>">Vazgeç</a>
        </div>
    </form>
</section>
