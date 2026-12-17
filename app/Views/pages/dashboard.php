<?php
/**
 * @var array<string,int> $kpis @var array<string,int> $fleet @var list<array> $monthly @var list<array> $top
 * @var list<array> $lowBattery @var list<array> $emptyStations @var list<array> $fullStations
 * @var list<array> $activeLoans @var list<array> $communes @var list<array> $mapStations
 */

use App\Core\Config;
use App\Support\Charts;
use App\Support\Format;

$occupancy = $kpis['bornes'] > 0 ? (int) round($kpis['en_station'] / $kpis['bornes'] * 100) : 0;
$mapData = [
    'center'   => Config::get('app.map'),
    'stations' => array_map(static fn(array $s): array => [
        'id' => $s['id'], 'nom' => $s['nom'], 'adresse' => $s['adresse'], 'commune' => $s['commune'],
        'lat' => $s['lat'], 'lng' => $s['lng'], 'bornes' => $s['bornes'], 'libres' => $s['libres'],
        'dispo' => $s['dispo'], 'maint' => $s['maint'], 'hs' => $s['hs'],
    ], $mapStations),
];
$alerts = [];
if ($lowBattery !== []) {
    $alerts[] = ['tone' => 'warn', 'icon' => 'battery', 'title' => count($lowBattery) . ' vélo' . (count($lowBattery) > 1 ? 's' : '') . ' à recharger',
        'text' => 'Batterie < 20 % : non empruntable' . (count($lowBattery) > 1 ? 's' : '') . ' (' . implode(', ', array_map(static fn($b) => '#' . $b['ref'], array_slice($lowBattery, 0, 6))) . ').',
        'href' => url('operations', ['op' => 'recharger_station']), 'cta' => 'Recharger'];
}
if ($emptyStations !== []) {
    $alerts[] = ['tone' => 'danger', 'icon' => 'pin', 'title' => count($emptyStations) . ' station' . (count($emptyStations) > 1 ? 's' : '') . ' sans vélo prêt',
        'text' => implode(', ', array_map(static fn($s) => $s['nom'], array_slice($emptyStations, 0, 4))) . (count($emptyStations) > 4 ? '…' : '') . '.',
        'href' => url('operations', ['op' => 'deplacer_velo']), 'cta' => 'Rééquilibrer'];
}
if ($fullStations !== []) {
    $alerts[] = ['tone' => 'warn', 'icon' => 'pin', 'title' => count($fullStations) . ' station' . (count($fullStations) > 1 ? 's' : '') . ' complète' . (count($fullStations) > 1 ? 's' : ''),
        'text' => 'Plus de borne libre : ' . implode(', ', array_map(static fn($s) => $s['nom'], array_slice($fullStations, 0, 4))) . '.',
        'href' => url('stations'), 'cta' => 'Voir les stations'];
}
if ($kpis['interventions'] > 0) {
    $alerts[] = ['tone' => 'info', 'icon' => 'wrench', 'title' => $kpis['interventions'] . ' intervention' . ($kpis['interventions'] > 1 ? 's' : '') . ' en cours',
        'text' => 'Des vélos sont immobilisés en maintenance.',
        'href' => url('operations', ['op' => 'fin_maintenance']), 'cta' => 'Clôturer'];
}
?>
<div class="page-head">
    <div>
        <h2 class="page-title">Vue d'ensemble du réseau</h2>
        <p class="page-sub">État de la flotte en temps réel · <?= (int) $kpis['communes'] ?> communes desservies · <?= (int) $kpis['adherents'] ?> adhérents</p>
    </div>
    <div class="page-actions">
        <a class="btn btn-success" href="<?= e(url('operations', ['op' => 'nouvel_emprunt'])) ?>"><?= icon('play', 16) ?> Nouvel emprunt</a>
        <a class="btn btn-primary" href="<?= e(url('operations', ['op' => 'retour_emprunt'])) ?>"><?= icon('return', 16) ?> Retour de vélo</a>
    </div>
</div>

<section class="kpis" aria-label="Indicateurs clés">
    <article class="kpi">
        <span class="kpi-icon tone-soft-ok"><?= icon('bike', 20) ?></span>
        <div><p class="kpi-label">Vélos disponibles</p>
            <p class="kpi-value"><?= (int) $kpis['dispo'] ?><small> / <?= (int) $kpis['velos'] ?></small></p></div>
    </article>
    <a class="kpi kpi-link" href="<?= e(url('consultations', ['r' => 'emprunts_en_cours'])) ?>">
        <span class="kpi-icon tone-soft-info"><?= icon('swap', 20) ?></span>
        <div><p class="kpi-label">En circulation</p>
            <p class="kpi-value"><?= (int) $kpis['en_cours'] ?></p></div>
    </a>
    <a class="kpi kpi-link" href="<?= e(url('stations')) ?>">
        <span class="kpi-icon tone-soft-primary"><?= icon('pin', 20) ?></span>
        <div><p class="kpi-label">Stations · <?= (int) $kpis['bornes'] ?> bornes</p>
            <p class="kpi-value"><?= (int) $kpis['stations'] ?></p></div>
    </a>
    <article class="kpi">
        <span class="kpi-icon tone-soft-primary"><?= icon('dashboard', 20) ?></span>
        <div><p class="kpi-label">Occupation des bornes</p>
            <p class="kpi-value"><?= $occupancy ?><small> %</small></p></div>
    </article>
    <article class="kpi">
        <span class="kpi-icon tone-soft-<?= $kpis['batterie_moy'] >= 50 ? 'ok' : 'warn' ?>"><?= icon('battery', 20) ?></span>
        <div><p class="kpi-label">Batterie moyenne</p>
            <p class="kpi-value"><?= (int) $kpis['batterie_moy'] ?><small> %</small></p></div>
    </article>
    <a class="kpi kpi-link" href="<?= e(url('consultations', ['r' => 'maintenance_recente'])) ?>">
        <span class="kpi-icon tone-soft-warn"><?= icon('wrench', 20) ?></span>
        <div><p class="kpi-label">Maintenance en cours</p>
            <p class="kpi-value"><?= (int) $kpis['interventions'] ?></p></div>
    </a>
</section>

<div class="grid grid-map">
    <section class="card card-flush">
        <header class="card-head pad">
            <div>
                <h3>Carte des stations</h3>
                <p class="muted small">Cliquez sur un repère pour voir les vélos et places libres.</p>
            </div>
            <span class="badge badge-neutral"><?= count($mapStations) ?> géolocalisée<?= count($mapStations) > 1 ? 's' : '' ?></span>
        </header>
        <div id="stations-map" class="map" role="application" aria-label="Carte des stations"></div>
        <ul class="map-legend">
            <li><i class="dot tone-bg-ok"></i> Vélos disponibles</li>
            <li><i class="dot tone-bg-warn"></i> Maintenance uniquement</li>
            <li><i class="dot tone-bg-neutral"></i> Aucun vélo prêt</li>
        </ul>
        <script type="application/json" id="map-data"><?= json_encode($mapData, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
    </section>

    <section class="card">
        <header class="card-head">
            <h3>Points d'attention</h3>
            <span class="badge badge-<?= $alerts === [] ? 'ok' : 'warn' ?>"><?= $alerts === [] ? 'RAS' : count($alerts) ?></span>
        </header>
        <?php if ($alerts === []): ?>
            <div class="empty"><?= icon('check', 24) ?><p>Tout est en ordre : aucune alerte sur le réseau.</p></div>
        <?php else: ?>
            <ul class="alert-list">
                <?php foreach ($alerts as $a): ?>
                    <li class="alert-row tone-line-<?= e($a['tone']) ?>">
                        <span class="alert-ico tone-soft-<?= e($a['tone']) ?>"><?= icon($a['icon'], 17) ?></span>
                        <div>
                            <strong><?= e($a['title']) ?></strong>
                            <p class="muted small"><?= e($a['text']) ?></p>
                        </div>
                        <a class="btn btn-ghost btn-sm" href="<?= e($a['href']) ?>"><?= e($a['cta']) ?></a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<div class="grid grid-3">
    <section class="card">
        <header class="card-head"><h3>État de la flotte</h3></header>
        <?= Charts::donut([
            ['label' => 'Disponibles',     'value' => $fleet['disponible'] ?? 0,     'tone' => 'ok'],
            ['label' => 'En utilisation',  'value' => $fleet['en_utilisation'] ?? 0, 'tone' => 'info'],
            ['label' => 'En maintenance',  'value' => $fleet['en_maintenance'] ?? 0, 'tone' => 'warn'],
            ['label' => 'Hors service',    'value' => $fleet['hors_service'] ?? 0,   'tone' => 'neutral'],
        ], 'vélos') ?>
    </section>
    <section class="card span-2">
        <header class="card-head">
            <div><h3>Emprunts par mois</h3><p class="muted small">12 derniers mois d'activité</p></div>
        </header>
        <?= Charts::columns($monthly, 'Emprunts par mois') ?>
    </section>
</div>

<div class="grid grid-2">
    <section class="card">
        <header class="card-head">
            <div><h3>Stations les plus utilisées</h3><p class="muted small">Nombre de départs, tous mois confondus</p></div>
            <a class="btn btn-ghost btn-sm" href="<?= e(url('statistiques', ['r' => 'stats_frequentation'])) ?>">Détail</a>
        </header>
        <?= Charts::rank($top, ' départs') ?>
    </section>

    <section class="card">
        <header class="card-head">
            <div><h3>Emprunts en cours</h3><p class="muted small">Vélos actuellement en circulation</p></div>
            <span class="badge badge-info"><?= count($activeLoans) ?></span>
        </header>
        <?php if ($activeLoans === []): ?>
            <div class="empty"><?= icon('bike', 24) ?><p>Aucun vélo en circulation.</p></div>
        <?php else: ?>
            <ul class="loan-list">
                <?php foreach ($activeLoans as $l): ?>
                    <li>
                        <span class="loan-bike"><?= icon('bike', 16) ?> #<?= (int) $l['velo'] ?></span>
                        <div>
                            <strong><?= e($l['adherent']) ?></strong>
                            <p class="muted small"><?= e($l['modele']) ?> · parti de <?= e($l['depart']) ?></p>
                        </div>
                        <span class="badge badge-neutral" title="<?= e(Format::dateTime($l['depart_le'])) ?>"><?= icon('clock', 12) ?> <?= e(Format::minutes((int) $l['minutes'])) ?></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>
</div>

<section class="card">
    <header class="card-head">
        <div><h3>Communes du réseau</h3><p class="muted small">Stations, capacité et vélos disponibles par commune</p></div>
        <span class="badge badge-neutral"><?= count($communes) ?> communes</span>
    </header>
    <?= \App\Core\View::partial('partials/data_table', [
        'columns' => ['nom' => 'Commune', 'stations' => 'Stations', 'bornes' => 'Bornes', 'dispo' => 'Vélos disponibles', 'adherents' => 'Adhérents'],
        'rows'    => $communes,
        'bar'     => 'dispo',
    ]) ?>
</section>
