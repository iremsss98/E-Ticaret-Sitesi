<?php /** @var array $old  @var array $errors  @var string $tab */ ?>
<section class="container section">
    <?= $view->partial('account/_nav', ['tab' => $tab]) ?>
    <div class="narrow-left">
        <form class="form card-form" action="<?= url('/hesabim/profil') ?>" method="post" novalidate>
            <?= csrf_field() ?>
            <?= $view->partial('partials/profile-fields', ['old' => $old, 'errors' => $errors]) ?>
            <button class="btn btn-primary" type="submit">Kaydet</button>
        </form>
    </div>
</section>
