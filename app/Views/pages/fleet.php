<?php
/** @var list<array<string,string|null>> $velos @var array<string,int> $counts @var array<string,string> $filters @var list<array> $stations */

use App\Support\Format;

$total = array_sum($counts);
$active = array_filter($filters, static fn($v) => $v !== '');
?>
<div class="page-head">
    <div>
        <h2 class="page-title">Flotte de vélos</h2>
        <p class="page-sub"><?= (int) $total ?> vélos électriques · état, batterie et localisation</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('operations', ['op' => 'ajouter_velo'])) ?>"><?= icon('bike', 16) ?> Ajouter un vélo</a>
    </div>
</div>

<nav class="pills" aria-label="Filtrer par état">
    <a class="pill<?= $filters['etat'] === '' ? ' is-active' : '' ?>" href="<?= e(url('velos', array_filter(['station' => $filters['station'], 'q' => $filters['q']]))) ?>">
        Tous <b><?= (int) $total ?></b>
    </a>
    <?php foreach (Format::STATES as $key => $meta): ?>
        <a class="pill pill-<?= e($meta['tone']) ?><?= $filters['etat'] === $key ? ' is-active' : '' ?>"
           href="<?= e(url('velos', array_filter(['etat' => $key, 'station' => $filters['station'], 'q' => $filters['q']]))) ?>">
            <i class="dot tone-bg-<?= e($meta['tone']) ?>"></i> <?= e($meta['label']) ?> <b><?= (int) ($counts[$key] ?? 0) ?></b>
        </a>
    <?php endforeach; ?>
</nav>

<section class="card">
    <form class="filters filters-inline" method="get" action="index.php">
        <input type="hidden" name="page" value="velos">
        <input type="hidden" name="etat" value="<?= e($filters['etat']) ?>">
        <label class="field grow">
            <span class="label-sm">Recherche</span>
            <span class="input-icon">
                <?= icon('search', 15) ?>
                <input class="input" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="Marque, modèle ou référence…">
            </span>
        </label>
        <label class="field">
            <span class="label-sm">Station</span>
            <select class="input" name="station" data-autosubmit>
                <option value="">Toutes les stations</option>
                <?php foreach ($stations as $s): ?>
                    <option value="<?= e($s['id']) ?>"<?= (string) $s['id'] === $filters['station'] ? ' selected' : '' ?>><?= e($s['label']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <button class="btn btn-primary" type="submit"><?= icon('filter', 15) ?> Filtrer</button>
        <?php if ($active): ?><a class="btn btn-ghost" href="<?= e(url('velos')) ?>">Réinitialiser</a><?php endif; ?>
    </form>

    <?php if ($velos === []): ?>
        <div class="empty"><?= icon('bike', 24) ?><p>Aucun vélo ne correspond à ces critères.</p></div>
    <?php else: ?>
        <div class="table-wrap">
            <table class="table" data-sortable>
                <thead>
                <tr>
                    <th class="sortable" scope="col"><button type="button" class="th-sort">Réf.<?= icon('chevron', 12) ?></button></th>
                    <th class="sortable" scope="col"><button type="button" class="th-sort">Vélo<?= icon('chevron', 12) ?></button></th>
                    <th class="sortable" scope="col"><button type="button" class="th-sort">État<?= icon('chevron', 12) ?></button></th>
                    <th class="sortable" scope="col"><button type="button" class="th-sort">Batterie<?= icon('chevron', 12) ?></button></th>
                    <th class="sortable" scope="col"><button type="button" class="th-sort">Station<?= icon('chevron', 12) ?></button></th>
                    <th class="sortable num" scope="col"><button type="button" class="th-sort">Kilométrage<?= icon('chevron', 12) ?></button></th>
                    <th class="sortable num" scope="col"><button type="button" class="th-sort">Emprunts<?= icon('chevron', 12) ?></button></th>
                    <th class="sortable" scope="col"><button type="button" class="th-sort">En service depuis<?= icon('chevron', 12) ?></button></th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($velos as $v): ?>
                    <tr>
                        <td data-sort="<?= (int) $v['reference'] ?>"><b>#<?= (int) $v['reference'] ?></b></td>
                        <td data-sort="<?= e(mb_strtolower($v['marque'] . ' ' . $v['modele'])) ?>"><?= e($v['marque']) ?> <span class="muted"><?= e($v['modele']) ?></span></td>
                        <td data-sort="<?= e($v['etat']) ?>"><?= Format::stateBadge((string) $v['etat']) ?></td>
                        <td data-sort="<?= (int) $v['batterie'] ?>"><?= Format::battery((int) $v['batterie']) ?></td>
                        <td data-sort="<?= e(mb_strtolower((string) $v['station'])) ?>">
                            <?php if ($v['station']): ?>
                                <a href="<?= e(url('velos', ['station' => $v['station_id']])) ?>"><?= e($v['station']) ?></a>
                            <?php else: ?><span class="muted">—</span><?php endif; ?>
                        </td>
                        <td class="num" data-sort="<?= e($v['km']) ?>"><?= e(Format::number($v['km'], 1)) ?> km</td>
                        <td class="num" data-sort="<?= (int) $v['nb_emprunts'] ?>"><?= (int) $v['nb_emprunts'] ?></td>
                        <td data-sort="<?= (int) strtotime((string) $v['mise_en_service']) ?>"><?= e(Format::date($v['mise_en_service'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="muted small table-foot"><?= count($velos) ?> vélo<?= count($velos) > 1 ? 's' : '' ?> affiché<?= count($velos) > 1 ? 's' : '' ?></p>
    <?php endif; ?>
</section>
