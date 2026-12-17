<?php
/**
 * Tableau triable / filtrable.
 * @var array<string,string> $columns nom de colonne SQL (minuscules) => libellé
 * @var list<array<string,string|null>> $rows
 * @var string|null $bar colonne à afficher avec une barre proportionnelle
 * @var bool $filter champ de filtrage (par défaut oui à partir de 6 lignes)
 * @var string $empty message si aucun résultat
 */

use App\Support\Format;

$GLOBALS['_table_counter'] = ($GLOBALS['_table_counter'] ?? 0) + 1;
$tableId = 'table-' . $GLOBALS['_table_counter'];
$bar = $bar ?? null;
$empty = $empty ?? 'Aucun résultat.';
$filter = ($filter ?? true) && count($rows) > 6;

$maxBar = 0.0;
if ($bar !== null) {
    foreach ($rows as $r) {
        $maxBar = max($maxBar, (float) ($r[$bar] ?? 0));
    }
}
// Alignement à droite des colonnes numériques (d'après la première valeur renseignée).
$numeric = [];
foreach ($columns as $name => $_) {
    foreach ($rows as $r) {
        if (($r[$name] ?? null) !== null && ($r[$name] ?? '') !== '') {
            $numeric[$name] = Format::cell($name, $r[$name])['num'];
            break;
        }
    }
}
?>
<?php if ($rows === []): ?>
    <div class="empty"><?= icon('info', 22) ?><p><?= e($empty) ?></p></div>
<?php else: ?>
    <?php if ($filter): ?>
        <div class="table-tools">
            <label class="input-icon">
                <?= icon('filter', 15) ?>
                <input type="search" class="input input-sm" placeholder="Filtrer les lignes…" data-table-filter="#<?= e($tableId) ?>" aria-label="Filtrer le tableau">
            </label>
            <span class="muted small" data-table-count="#<?= e($tableId) ?>"><?= count($rows) ?> lignes</span>
        </div>
    <?php endif; ?>
    <div class="table-wrap">
        <table class="table" id="<?= e($tableId) ?>" data-sortable>
            <thead>
            <tr>
                <?php foreach ($columns as $name => $label): ?>
                    <th scope="col" class="<?= !empty($numeric[$name]) ? 'num ' : '' ?>sortable" aria-sort="none">
                        <button type="button" class="th-sort"><?= e($label) ?><?= icon('chevron', 12) ?></button>
                    </th>
                <?php endforeach; ?>
            </tr>
            </thead>
            <tbody>
            <?php foreach ($rows as $r): ?>
                <tr>
                    <?php foreach ($columns as $name => $_):
                        $c = Format::cell($name, $r[$name] ?? null);
                    ?>
                        <td class="<?= !empty($numeric[$name]) ? 'num' : '' ?>" data-sort="<?= e($c['sort']) ?>">
                            <?php if ($bar === $name && $maxBar > 0): ?>
                                <span class="cell-bar">
                                    <span class="cell-bar-fill" style="width:<?= round((float) $r[$name] / $maxBar * 100) ?>%"></span>
                                    <span class="cell-bar-value"><?= $c['html'] ?></span>
                                </span>
                            <?php else: ?>
                                <?= $c['html'] ?>
                            <?php endif; ?>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>
