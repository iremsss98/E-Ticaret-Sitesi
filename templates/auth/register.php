<?php /** @var array $old  @var array $errors */ ?>
<section class="container auth section">
    <div class="auth-card card-form">
        <h1>Üye ol</h1>
        <p class="muted">Zaten üye misin? <a href="<?= url('/giris') ?>">Giriş yap</a></p>

        <form class="form" action="<?= url('/kayit') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <?= $view->partial('partials/profile-fields', ['old' => $old, 'errors' => $errors]) ?>
            <div class="field">
                <label for="password">Şifre</label>
                <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" required<?= invalid_attr($errors, 'password') ?>>
                <p class="hint">En az 8 karakter</p>
                <?= field_error($errors, 'password') ?>
            </div>
            <div class="field">
                <label for="password_confirmation">Şifre (tekrar)</label>
                <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" required<?= invalid_attr($errors, 'password_confirmation') ?>>
                <?= field_error($errors, 'password_confirmation') ?>
            </div>
            <p class="hint">Telefon numaran ve e-postan yalnızca giriş yapmış üyelere, ilanlarında gösterilir.</p>
            <button class="btn btn-primary btn-block" type="submit">Hesap oluştur</button>
        </form>
    </div>
</section>
