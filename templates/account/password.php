<?php /** @var array $errors  @var string $tab */ ?>
<section class="container section">
    <?= $view->partial('account/_nav', ['tab' => $tab]) ?>
    <div class="narrow-left">
        <form class="form card-form" action="<?= url('/hesabim/sifre') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <div class="field">
                <label for="current">Mevcut şifre</label>
                <input id="current" type="password" name="current" autocomplete="current-password" required<?= invalid_attr($errors, 'current') ?>>
                <?= field_error($errors, 'current') ?>
            </div>
            <div class="field">
                <label for="password">Yeni şifre</label>
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required<?= invalid_attr($errors, 'password') ?>>
                <p class="hint">En az 8 karakter</p>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="field">
                <label for="confirmation">Yeni şifre (tekrar)</label>
                <input id="confirmation" type="password" name="confirmation" autocomplete="new-password" required<?= invalid_attr($errors, 'confirmation') ?>>
                <?= field_error($errors, 'confirmation') ?>
            </div>
            <button class="btn btn-primary" type="submit">Şifreyi değiştir</button>
        </form>
    </div>
</section>
