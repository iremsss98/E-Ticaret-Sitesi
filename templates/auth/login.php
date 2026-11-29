<?php /** @var array $old  @var array $errors  @var string $next */ ?>
<section class="container auth section">
    <div class="auth-card card-form">
        <h1>Giriş yap</h1>
        <p class="muted">Hesabın yok mu? <a href="<?= url('/kayit') ?>">Hemen üye ol</a></p>

        <form class="form" action="<?= url('/giris') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="next" value="<?= e($next) ?>">
            <div class="field">
                <label for="email">E-posta</label>
                <input id="email" type="email" name="email" autocomplete="email" required autofocus value="<?= e($old['email'] ?? '') ?>"<?= invalid_attr($errors, 'email') ?>>
                <?= field_error($errors, 'email') ?>
            </div>
            <div class="field">
                <label for="password">Şifre</label>
                <input id="password" type="password" name="password" autocomplete="current-password" required>
            </div>
            <button class="btn btn-primary btn-block" type="submit">Giriş yap</button>
        </form>

        <?php if ($demo): ?>
            <div class="demo-login">
                <p class="muted small">Siteyi denemek için üye olmana gerek yok:</p>
                <form action="<?= url('/giris/demo') ?>" method="post">
                    <?= csrf_field() ?>
                    <input type="hidden" name="next" value="<?= e($next) ?>">
                    <button class="btn btn-ghost btn-block" type="submit"><?= icon('user') ?> Demo hesabıyla giriş yap</button>
                </form>
            </div>
        <?php endif; ?>
    </div>
</section>
