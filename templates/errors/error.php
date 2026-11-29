<?php /** @var int $status  @var string $message */ ?>
<section class="container narrow empty-state">
    <p class="empty-emoji" aria-hidden="true"><?= $status === 404 ? '🔍' : '🙈' ?></p>
    <h1><?= $status === 404 ? 'Sayfa bulunamadı' : 'Bir sorun oluştu' ?></h1>
    <p class="muted"><?= e($message) ?></p>
    <p><a class="btn btn-primary" href="<?= url('/') ?>">Ana sayfaya dön</a></p>
</section>
