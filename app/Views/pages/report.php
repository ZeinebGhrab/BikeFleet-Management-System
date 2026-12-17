<?php
/**
 * @var string $kind @var array<string,array> $reports @var string $key @var array $report @var array $options
 * @var array<string,string> $values @var array<string,string> $columns @var list<array> $rows @var string|null $error
 */

use App\Core\View;
use App\Support\Format;

$route = $kind === 'consultation' ? 'consultations' : 'statistiques';
$csvUrl = url($route, ['r' => $key, 'format' => 'csv'] + $values);

// SQL lisible : on retire l'indentation commune et on colore les mots-clés.
$lines = explode("\n", $report['sql']);
$indent = PHP_INT_MAX;
foreach (array_slice($lines, 1) as $l) {
    if (trim($l) !== '') {
        $indent = min($indent, strlen($l) - strlen(ltrim($l, ' ')));
    }
}
$indent = $indent === PHP_INT_MAX ? 0 : $indent;
$pretty = implode("\n", array_map(static fn($i, $l) => $i === 0 ? ltrim($l) : (strlen($l) >= $indent ? substr($l, $indent) : ltrim($l)), array_keys($lines), $lines));
$sqlHtml = preg_replace(
    '/\b(SELECT|DISTINCT ON|DISTINCT|FROM|LEFT JOIN|JOIN|ON|WHERE|GROUP BY|ORDER BY|HAVING|WITH|AS|AND|OR|NOT|IN|IS NULL|IS NOT NULL|EXCEPT|OVER|PARTITION BY|COUNT|SUM|AVG|ROUND|RANK|COALESCE|INTERVAL|DESC|NULLS LAST|FILTER)\b/',
    '<span class="kw">$1</span>',
    e($pretty)
);
?>
<div class="page-head">
    <div>
        <h2 class="page-title"><?= $kind === 'consultation' ? 'Consultations' : 'Statistiques' ?></h2>
        <p class="page-sub"><?= count($reports) ?> requêtes prédéfinies — résultats triables, filtrables et exportables en CSV.</p>
    </div>
</div>

<div class="split">
    <aside class="card report-nav" aria-label="Requêtes">
        <?php $i = 0; foreach ($reports as $k => $r): $i++; ?>
            <a class="report-link<?= $k === $key ? ' is-active' : '' ?>" href="<?= e(url($route, ['r' => $k])) ?>"<?= $k === $key ? ' aria-current="page"' : '' ?>>
                <span class="report-ico"><?= icon($r['icon'], 17) ?></span>
                <span><strong><?= e($r['title']) ?></strong></span>
            </a>
        <?php endforeach; ?>
    </aside>

    <section class="card report-main">
        <header class="card-head">
            <div>
                <h3><?= e($report['title']) ?></h3>
                <p class="muted"><?= e($report['description']) ?></p>
            </div>
            <span class="badge badge-neutral"><?= count($rows) ?> résultat<?= count($rows) > 1 ? 's' : '' ?></span>
        </header>

        <?php if ($report['params'] !== []): ?>
            <form class="filters filters-inline" method="get" action="index.php">
                <input type="hidden" name="page" value="<?= e($route) ?>">
                <input type="hidden" name="r" value="<?= e($key) ?>">
                <?php foreach ($report['params'] as $p): ?>
                    <label class="field grow">
                        <span class="label-sm"><?= e($p['label']) ?></span>
                        <?php if ($p['type'] === 'select'): ?>
                            <select class="input" name="<?= e($p['name']) ?>" data-autosubmit>
                                <?php foreach ($options[$p['options']] ?? [] as $o): ?>
                                    <option value="<?= e($o['id']) ?>"<?= (string) $o['id'] === $values[$p['name']] ? ' selected' : '' ?>><?= e($o['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php else: ?>
                            <input class="input" type="<?= e($p['type']) ?>" name="<?= e($p['name']) ?>" value="<?= e($values[$p['name']]) ?>" data-autosubmit>
                        <?php endif; ?>
                    </label>
                <?php endforeach; ?>
            </form>
        <?php endif; ?>

        <div class="toolbar">
            <details class="sql-box">
                <summary><?= icon('code', 15) ?> Voir la requête SQL</summary>
                <pre><code><?= $sqlHtml ?></code></pre>
            </details>
            <?php if ($rows !== []): ?>
                <a class="btn btn-ghost btn-sm" href="<?= e($csvUrl) ?>"><?= icon('download', 15) ?> Exporter en CSV</a>
            <?php endif; ?>
        </div>

        <?php if ($error !== null): ?>
            <div class="alert alert-error"><?= icon('alert', 18) ?><div><?= e($error) ?></div></div>
        <?php else: ?>
            <?= View::partial('partials/data_table', [
                'columns' => $columns,
                'rows'    => $rows,
                'bar'     => $report['bar'] ?? null,
                'empty'   => 'Aucun résultat pour ces paramètres.',
            ]) ?>
        <?php endif; ?>
    </section>
</div>
