<?php /** Kayıt ve profil formlarındaki ortak alanlar. @var array $old  @var array $errors */
$o = static fn (string $k) => e($old[$k] ?? '');
?>
<div class="field-row">
    <div class="field">
        <label for="first_name">Ad</label>
        <input id="first_name" name="first_name" autocomplete="given-name" maxlength="100" required value="<?= $o('first_name') ?>"<?= invalid_attr($errors, 'first_name') ?>>
        <?= field_error($errors, 'first_name') ?>
    </div>
    <div class="field">
        <label for="last_name">Soyad</label>
        <input id="last_name" name="last_name" autocomplete="family-name" maxlength="100" required value="<?= $o('last_name') ?>"<?= invalid_attr($errors, 'last_name') ?>>
        <?= field_error($errors, 'last_name') ?>
    </div>
</div>
<div class="field">
    <label for="email">E-posta</label>
    <input id="email" type="email" name="email" autocomplete="email" maxlength="190" required value="<?= $o('email') ?>"<?= invalid_attr($errors, 'email') ?>>
    <?= field_error($errors, 'email') ?>
</div>
<div class="field-row">
    <div class="field">
        <label for="phone">Telefon</label>
        <input id="phone" type="tel" name="phone" autocomplete="tel" placeholder="05xx xxx xx xx" required value="<?= $o('phone') ?>"<?= invalid_attr($errors, 'phone') ?>>
        <?= field_error($errors, 'phone') ?>
    </div>
    <div class="field">
        <label for="city">Şehir <span class="optional">(isteğe bağlı)</span></label>
        <input id="city" name="city" list="cities" maxlength="60" autocomplete="address-level1" value="<?= $o('city') ?>"<?= invalid_attr($errors, 'city') ?>>
        <datalist id="cities"><?php foreach (TR_CITIES as $city): ?><option value="<?= e($city) ?>"><?php endforeach; ?></datalist>
        <?= field_error($errors, 'city') ?>
    </div>
</div>
