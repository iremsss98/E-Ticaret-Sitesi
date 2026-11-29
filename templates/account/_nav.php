<?php /** @var string $tab  @var array $currentUser */
$tabs = [
    'listings'  => ['/hesabim', 'İlanlarım'],
    'favorites' => ['/hesabim/favoriler', 'Favorilerim'],
    'profile'   => ['/hesabim/profil', 'Profilim'],
    'password'  => ['/hesabim/sifre', 'Şifre'],
];
?>
<div class="account-head">
    <span class="avatar avatar-lg" aria-hidden="true"><?= e(mb_substr($currentUser['first_name'], 0, 1)) ?></span>
    <div>
        <h1>Merhaba, <?= e($currentUser['first_name']) ?></h1>
        <p class="muted">Üyelik: <?= e(month_year($currentUser['created_at'])) ?></p>
    </div>
</div>
<nav class="tabs" aria-label="Hesap menüsü">
    <?php foreach ($tabs as $key => [$path, $label]): ?>
        <a href="<?= url($path) ?>"<?= $tab === $key ? ' class="is-active" aria-current="page"' : '' ?>><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
