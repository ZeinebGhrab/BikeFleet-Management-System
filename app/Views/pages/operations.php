<?php
/**
 * @var array<string,array> $groups @var array<string,array> $all @var string $key @var array $operation
 * @var array $options @var array<string,string> $values @var array<string,string> $errors @var string|null $formError
 * @var array<string,float> $distances
 */

use App\Core\View;
?>
<div class="page-head">
    <div>
        <h2 class="page-title">Opérations</h2>
        <p class="page-sub">Les gestes métier du quotidien. Les règles (batterie, capacité des stations, emprunt unique…) sont contrôlées par PostgreSQL.</p>
    </div>
</div>

<div class="split">
    <aside class="card report-nav" aria-label="Opérations">
        <?php foreach ($groups as $gk => $g): ?>
            <p class="nav-sub"><?= icon($g['icon'], 14) ?> <?= e($g['title']) ?></p>
            <?php foreach ($all as $k => $op): if ($op['group'] !== $gk) { continue; } ?>
                <a class="report-link<?= $k === $key ? ' is-active' : '' ?>" href="<?= e(url('operations', ['op' => $k])) ?>"<?= $k === $key ? ' aria-current="page"' : '' ?>>
                    <span class="report-ico tone-soft-<?= $op['tone'] === 'success' ? 'ok' : e($op['tone'] === 'danger' ? 'danger' : ($op['tone'] === 'warning' ? 'warn' : 'primary')) ?>"><?= icon($op['icon'], 16) ?></span>
                    <span><strong><?= e($op['title']) ?></strong></span>
                </a>
            <?php endforeach; ?>
        <?php endforeach; ?>
    </aside>

    <section class="card report-main">
        <header class="card-head">
            <div>
                <h3><?= e($operation['title']) ?></h3>
                <p class="muted"><?= e($operation['desc']) ?></p>
            </div>
            <span class="badge badge-neutral"><?= e($groups[$operation['group']]['title']) ?></span>
        </header>

        <?php if ($formError): ?>
            <div class="alert alert-error"><?= icon('alert', 18) ?><div><?= e($formError) ?></div></div>
        <?php endif; ?>

        <?php
        $empty = false;
        foreach ($operation['fields'] as $f) {
            if (($f['type'] ?? '') === 'select' && !empty($f['required']) && is_string($f['options'] ?? null) && ($options[$f['options']] ?? []) === []) {
                $empty = $f;
                break;
            }
        }
        ?>
        <?php if ($empty): ?>
            <div class="empty"><?= icon('info', 24) ?><p>Rien à traiter pour le moment : aucun choix disponible pour « <?= e($empty['label']) ?> ».</p></div>
        <?php else: ?>
            <form method="post" action="<?= e(url('operations', ['op' => $key])) ?>" class="form" data-form
                  <?= $distances !== [] ? "data-distances='" . e(json_encode($distances)) . "'" : '' ?>
                  <?= !empty($operation['confirm']) ? 'data-confirm="' . e($operation['confirm']) . '"' : '' ?>>
                <?= csrf_field() ?>
                <input type="hidden" name="op" value="<?= e($key) ?>">
                <?= View::partial('partials/form_fields', ['fields' => $operation['fields'], 'values' => $values, 'errors' => $errors, 'options' => $options]) ?>
                <div class="form-actions">
                    <button class="btn btn-<?= e($operation['tone'] === 'warning' ? 'warning' : $operation['tone']) ?>" type="submit"><?= icon($operation['icon'], 16) ?> <?= e($operation['submit']) ?></button>
                </div>
            </form>
        <?php endif; ?>
    </section>
</div>
