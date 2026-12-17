<?php
/**
 * @var array<string,array> $entities @var string $entity @var array $def @var array $options
 * @var array<string,string> $values @var array<string,string> $errors @var string|null $formError @var list<array> $recent
 */

use App\Core\View;
?>
<div class="page-head">
    <div>
        <h2 class="page-title">Ajout de données</h2>
        <p class="page-sub">Alimentez directement une table. Les identifiants sont générés automatiquement ; les règles de la base (triggers, contraintes) restent appliquées.</p>
    </div>
</div>

<nav class="pills pills-scroll" aria-label="Table à alimenter">
    <?php foreach ($entities as $key => $e): ?>
        <a class="pill<?= $key === $entity ? ' is-active' : '' ?>" href="<?= e(url('ajout', ['type' => $key])) ?>"<?= $key === $entity ? ' aria-current="page"' : '' ?>>
            <?= icon($e['icon'], 15) ?> <?= e($e['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>

<div class="split split-form">
    <section class="card">
        <header class="card-head">
            <div>
                <h3>Nouvelle ligne — <?= e($def['label']) ?></h3>
                <p class="muted small"><?= e($def['hint']) ?></p>
            </div>
            <span class="badge badge-neutral"><?= icon($def['icon'], 13) ?> <?= e($def['table']) ?></span>
        </header>

        <?php if ($formError): ?>
            <div class="alert alert-error"><?= icon('alert', 18) ?><div><?= e($formError) ?></div></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('ajout', ['type' => $entity])) ?>" class="form" data-form>
            <?= csrf_field() ?>
            <input type="hidden" name="type" value="<?= e($entity) ?>">
            <?= View::partial('partials/form_fields', ['fields' => $def['fields'], 'values' => $values, 'errors' => $errors, 'options' => $options]) ?>
            <div class="form-actions">
                <button class="btn btn-success" type="submit"><?= icon('plus', 16) ?> Ajouter</button>
                <button class="btn btn-ghost" type="reset">Réinitialiser</button>
            </div>
        </form>
    </section>

    <section class="card">
        <header class="card-head">
            <div><h3>Dernières lignes</h3><p class="muted small">Table « <?= e($def['table']) ?> »</p></div>
        </header>
        <?= View::partial('partials/data_table', ['columns' => $def['columns'], 'rows' => $recent, 'filter' => false, 'empty' => 'Cette table est vide.']) ?>
    </section>
</div>
