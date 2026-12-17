<?php
/** @var list<array<string,mixed>> $stations @var array<int,string> $communes @var int|null $selectedCommune */
?>
<div class="page-head">
    <div>
        <h2 class="page-title">Stations</h2>
        <p class="page-sub"><?= count($stations) ?> stations · occupation des bornes et disponibilité des vélos</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-primary" href="<?= e(url('operations', ['op' => 'ajouter_station'])) ?>"><?= icon('pin', 16) ?> Créer une station</a>
    </div>
</div>

<section class="card filters" data-grid-filter="#station-grid">
    <label class="field grow">
        <span class="label-sm">Rechercher</span>
        <span class="input-icon">
            <?= icon('search', 15) ?>
            <input class="input" type="search" placeholder="Nom, adresse, commune…" data-filter-text aria-label="Rechercher une station">
        </span>
    </label>
    <label class="field">
        <span class="label-sm">Commune</span>
        <select class="input" data-filter-select="commune" aria-label="Filtrer par commune">
            <option value="">Toutes les communes</option>
            <?php foreach ($communes as $id => $nom): ?>
                <option value="<?= (int) $id ?>"<?= $selectedCommune === (int) $id ? ' selected' : '' ?>><?= e($nom) ?></option>
            <?php endforeach; ?>
        </select>
    </label>
    <label class="field">
        <span class="label-sm">Disponibilité</span>
        <select class="input" data-filter-select="avail" aria-label="Filtrer par disponibilité">
            <option value="">Toutes</option>
            <option value="ok">Avec vélos disponibles</option>
            <option value="none">Sans vélo disponible</option>
            <option value="full">Complètes</option>
        </select>
    </label>
    <span class="muted small filter-count" data-filter-count></span>
</section>

<div class="station-grid" id="station-grid">
    <?php foreach ($stations as $s):
        $tone = $s['taux'] >= 100 ? 'danger' : ($s['taux'] >= 75 ? 'warn' : 'ok');
    ?>
        <article class="card station-card"
                 data-item
                 data-text="<?= e(mb_strtolower($s['nom'] . ' ' . $s['adresse'] . ' ' . $s['commune'])) ?>"
                 data-commune="<?= (int) $s['commune_id'] ?>"
                 data-dispo="<?= (int) $s['dispo'] ?>"
                 data-libres="<?= (int) $s['libres'] ?>">
            <header>
                <div>
                    <span class="eyebrow">Station #<?= (int) $s['id'] ?> · <?= e($s['commune']) ?></span>
                    <h3><?= e($s['nom']) ?></h3>
                    <p class="muted small"><?= e($s['adresse']) ?></p>
                </div>
                <span class="station-count"><strong><?= (int) $s['dispo'] ?></strong><small>dispo</small></span>
            </header>

            <div class="occupancy">
                <div class="occupancy-head">
                    <span>Bornes occupées</span><b><?= (int) $s['present'] ?> / <?= (int) $s['bornes'] ?></b>
                </div>
                <div class="meter" role="meter" aria-valuemin="0" aria-valuemax="<?= (int) $s['bornes'] ?>" aria-valuenow="<?= (int) $s['present'] ?>">
                    <span class="meter-fill meter-<?= e($tone) ?>" style="width:<?= min(100, (int) $s['taux']) ?>%"></span>
                </div>
                <p class="muted small"><?= (int) $s['libres'] ?> place<?= $s['libres'] > 1 ? 's' : '' ?> libre<?= $s['libres'] > 1 ? 's' : '' ?></p>
            </div>

            <div class="badges">
                <?= \App\Support\Format::badge($s['dispo'] . ' disponible' . ($s['dispo'] > 1 ? 's' : ''), $s['dispo'] > 0 ? 'ok' : 'neutral') ?>
                <?php if ($s['maint'] > 0): ?><?= \App\Support\Format::badge($s['maint'] . ' en maintenance', 'warn') ?><?php endif; ?>
                <?php if ($s['hs'] > 0): ?><?= \App\Support\Format::badge($s['hs'] . ' hors service', 'neutral') ?><?php endif; ?>
            </div>

            <footer>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('velos', ['station' => $s['id']])) ?>"><?= icon('bike', 15) ?> Voir les vélos</a>
                <a class="btn btn-ghost btn-sm" href="<?= e(url('consultations', ['r' => 'stations_commune', 'commune_id' => $s['commune_id']])) ?>">Commune</a>
            </footer>
        </article>
    <?php endforeach; ?>
</div>
<div class="empty" data-empty hidden><?= icon('search', 24) ?><p>Aucune station ne correspond à ces filtres.</p></div>
