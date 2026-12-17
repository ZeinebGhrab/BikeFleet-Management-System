<?php /** @var string $heading @var string $message @var int $status */ ?>
<section class="card error-card">
    <div class="error-code"><?= (int) $status ?></div>
    <h2><?= e($heading) ?></h2>
    <p class="muted"><?= e($message) ?></p>
    <a class="btn btn-primary" href="<?= e(url('dashboard')) ?>"><?= icon('dashboard', 16) ?> Retour au tableau de bord</a>
</section>
