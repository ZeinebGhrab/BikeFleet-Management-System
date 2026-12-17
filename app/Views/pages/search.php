<?php
/** @var string $q @var string $type @var array{adherent:list,station:list,commune:list} $results @var int $total */

use App\Support\Format;

$tabs = ['all' => 'Tout', 'adherent' => 'Adhérents', 'station' => 'Stations', 'commune' => 'Communes'];
$show = static fn(string $kind): bool => $type === 'all' || $type === $kind;
$visible = 0;
foreach (['adherent', 'station', 'commune'] as $k) {
    if ($show($k)) {
        $visible += count($results[$k]);
    }
}
?>
<div class="page-head">
    <div>
        <h2 class="page-title">Recherche</h2>
        <p class="page-sub">Adhérents (nom, prénom, e-mail, téléphone, n°), stations (nom, adresse) et communes.</p>
    </div>
</div>

<section class="card">
    <form class="search-hero" method="get" action="index.php" role="search">
        <input type="hidden" name="page" value="recherche">
        <input type="hidden" name="type" value="<?= e($type) ?>">
        <span class="input-icon grow">
            <?= icon('search', 18) ?>
            <input class="input input-lg" type="search" name="q" value="<?= e($q) ?>" placeholder="Ex : Dupont, Gare Saint-Jean, Bordeaux, 12…" autofocus autocomplete="off" aria-label="Terme de recherche">
        </span>
        <button class="btn btn-primary btn-lg" type="submit">Rechercher</button>
    </form>

    <nav class="pills" aria-label="Catégorie">
        <?php foreach ($tabs as $key => $label):
            $count = $key === 'all' ? $total : count($results[$key]);
        ?>
            <a class="pill<?= $type === $key ? ' is-active' : '' ?>" href="<?= e(url('recherche', array_filter(['type' => $key, 'q' => $q]))) ?>">
                <?= e($label) ?><?php if ($q !== ''): ?> <b><?= (int) $count ?></b><?php endif; ?>
            </a>
        <?php endforeach; ?>
    </nav>
</section>

<?php if ($q === ''): ?>
    <section class="card empty-lg">
        <?= icon('search', 32) ?>
        <h3>Que cherchez-vous ?</h3>
        <p class="muted">Tapez un nom, une adresse e-mail, un numéro d'adhérent ou le nom d'une station pour afficher sa fiche détaillée.</p>
    </section>
<?php elseif ($visible === 0): ?>
    <section class="card empty-lg">
        <?= icon('info', 32) ?>
        <h3>Aucun résultat pour « <?= e($q) ?> »</h3>
        <p class="muted">Vérifiez l'orthographe ou élargissez la catégorie à « Tout ».</p>
    </section>
<?php endif; ?>

<?php if ($show('adherent') && $results['adherent'] !== []): ?>
    <section class="result-section">
        <h3 class="section-title"><?= icon('users', 18) ?> Adhérents <span class="badge badge-neutral"><?= count($results['adherent']) ?></span></h3>
        <div class="cards-grid">
            <?php foreach ($results['adherent'] as $a): ?>
                <article class="card detail-card">
                    <header>
                        <div class="avatar" aria-hidden="true"><?= e(mb_strtoupper(mb_substr((string) $a['prenom'], 0, 1) . mb_substr((string) $a['nom'], 0, 1))) ?></div>
                        <div>
                            <span class="eyebrow">Adhérent #<?= (int) $a['id'] ?></span>
                            <h4><?= e($a['prenom'] . ' ' . $a['nom']) ?></h4>
                        </div>
                        <?= $a['velo_en_cours'] !== null
                            ? Format::badge('Vélo #' . (int) $a['velo_en_cours'] . ' en cours', 'info')
                            : Format::badge('Aucun emprunt actif', 'neutral') ?>
                    </header>
                    <dl class="dl">
                        <div><dt>Commune</dt><dd><?= e($a['commune']) ?></dd></div>
                        <div><dt>Adresse</dt><dd><?= $a['adresse'] ? e($a['adresse']) : '<span class="muted">—</span>' ?></dd></div>
                        <div><dt>E-mail</dt><dd><a href="mailto:<?= e($a['email']) ?>"><?= e($a['email']) ?></a></dd></div>
                        <div><dt>Téléphone</dt><dd><?= $a['telephone'] ? e($a['telephone']) : '<span class="muted">—</span>' ?></dd></div>
                        <div><dt>Adhésion</dt><dd><?= e(Format::date($a['adhesion'])) ?></dd></div>
                        <div><dt>Emprunts</dt><dd><?= (int) $a['nb_emprunts'] ?><?= $a['depart_en_cours'] ? ' · départ de ' . e($a['depart_en_cours']) : '' ?></dd></div>
                    </dl>
                    <footer>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('consultations', ['r' => 'emprunts_adherent', 'adherent_id' => $a['id']])) ?>">Historique des emprunts <?= icon('arrow', 14) ?></a>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($show('station') && $results['station'] !== []): ?>
    <section class="result-section">
        <h3 class="section-title"><?= icon('pin', 18) ?> Stations <span class="badge badge-neutral"><?= count($results['station']) ?></span></h3>
        <div class="cards-grid">
            <?php foreach ($results['station'] as $s):
                $bornes = (int) $s['bornes'];
                $present = (int) $s['present'];
                $libres = max(0, $bornes - $present);
            ?>
                <article class="card detail-card">
                    <header>
                        <span class="avatar avatar-pin" aria-hidden="true"><?= icon('pin', 18) ?></span>
                        <div>
                            <span class="eyebrow">Station #<?= (int) $s['id'] ?></span>
                            <h4><?= e($s['nom']) ?></h4>
                        </div>
                        <?= Format::badge((int) $s['dispo'] . ' dispo', (int) $s['dispo'] > 0 ? 'ok' : 'neutral') ?>
                    </header>
                    <dl class="dl">
                        <div><dt>Commune</dt><dd><?= e($s['commune']) ?></dd></div>
                        <div><dt>Adresse</dt><dd><?= e($s['adresse']) ?></dd></div>
                        <div><dt>GPS</dt><dd><?= e($s['gps']) ?></dd></div>
                        <div><dt>Places libres</dt><dd><?= $libres ?> sur <?= $bornes ?> bornes</dd></div>
                        <div><dt>Parc présent</dt><dd class="badges">
                            <?= Format::badge((int) $s['dispo'] . ' dispo', 'ok') ?>
                            <?php if ((int) $s['maint'] > 0): ?><?= Format::badge((int) $s['maint'] . ' maint.', 'warn') ?><?php endif; ?>
                            <?php if ((int) $s['hs'] > 0): ?><?= Format::badge((int) $s['hs'] . ' HS', 'neutral') ?><?php endif; ?>
                        </dd></div>
                    </dl>
                    <footer>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('velos', ['station' => $s['id']])) ?>"><?= icon('bike', 15) ?> Voir les vélos</a>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('consultations', ['r' => 'stations_commune', 'commune_id' => $s['commune_id']])) ?>">Stations de <?= e($s['commune']) ?></a>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>

<?php if ($show('commune') && $results['commune'] !== []): ?>
    <section class="result-section">
        <h3 class="section-title"><?= icon('building', 18) ?> Communes <span class="badge badge-neutral"><?= count($results['commune']) ?></span></h3>
        <div class="cards-grid">
            <?php foreach ($results['commune'] as $c): ?>
                <article class="card detail-card">
                    <header>
                        <span class="avatar avatar-pin" aria-hidden="true"><?= icon('building', 18) ?></span>
                        <div>
                            <span class="eyebrow">Commune #<?= (int) $c['id'] ?></span>
                            <h4><?= e($c['nom']) ?></h4>
                        </div>
                        <?= Format::badge((int) $c['stations'] . ' station' . ((int) $c['stations'] > 1 ? 's' : ''), 'neutral') ?>
                    </header>
                    <dl class="dl">
                        <div><dt>Capacité</dt><dd><?= (int) $c['bornes'] ?> bornes</dd></div>
                        <div><dt>Vélos disponibles</dt><dd><?= (int) $c['dispo'] ?></dd></div>
                        <div><dt>Adhérents domiciliés</dt><dd><?= (int) $c['adherents'] ?></dd></div>
                    </dl>
                    <footer>
                        <a class="btn btn-ghost btn-sm" href="<?= e(url('consultations', ['r' => 'stations_commune', 'commune_id' => $c['id']])) ?>">Voir les stations <?= icon('arrow', 14) ?></a>
                    </footer>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
<?php endif; ?>
