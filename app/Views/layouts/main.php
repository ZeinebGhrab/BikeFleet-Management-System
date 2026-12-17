<?php
/** @var string $content @var string $title @var string $route @var list<array{type:string,message:string}> $flashes */

use App\Catalog\Navigation;
use App\Core\Config;

$appName = (string) Config::get('app.name', 'VéloMétropole');
$pageTitle = $title !== '' ? $title . ' — ' . $appName : $appName;
$withMap = $withMap ?? false;
$toasts = array_filter($flashes, static fn(array $f): bool => $f['type'] === 'success');
$alerts = array_filter($flashes, static fn(array $f): bool => $f['type'] !== 'success');
?>
<!DOCTYPE html>
<html lang="fr" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($pageTitle) ?></title>
    <meta name="color-scheme" content="light dark">
    <link rel="icon" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 24 24' fill='none' stroke='%232563eb' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Ccircle cx='5.5' cy='17.5' r='3.5'/%3E%3Ccircle cx='18.5' cy='17.5' r='3.5'/%3E%3Ccircle cx='15' cy='5' r='1'/%3E%3Cpath d='M12 17.5V14l-3-3 4-3 2 3h2'/%3E%3C/svg%3E">
    <script>
        // Thème appliqué avant le premier rendu (évite le flash blanc).
        (function () {
            try {
                var t = localStorage.getItem('theme');
                if (!t) t = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
                document.documentElement.setAttribute('data-theme', t);
            } catch (e) {}
        })();
    </script>
    <link rel="stylesheet" href="<?= e(asset('css/tokens.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/base.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/layout.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/components.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('css/pages.css')) ?>">
    <?php if ($withMap): ?>
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" crossorigin="">
    <?php endif; ?>
</head>
<body>
<a class="skip-link" href="#content">Aller au contenu</a>

<div class="app">
    <aside class="sidebar" id="sidebar" aria-label="Navigation principale">
        <a class="brand" href="<?= e(url('dashboard')) ?>">
            <span class="brand-mark"><?= icon('bike', 22) ?></span>
            <span class="brand-name">Vélo<span>Métropole</span></span>
        </a>

        <nav class="nav">
            <?php foreach (Navigation::groups() as $group): ?>
                <div class="nav-group">
                    <p class="nav-title"><?= e($group['title']) ?></p>
                    <?php foreach ($group['items'] as $item): ?>
                        <a class="nav-link<?= $item['route'] === $route ? ' is-active' : '' ?>"
                           href="<?= e(url($item['route'])) ?>"
                           <?= $item['route'] === $route ? 'aria-current="page"' : '' ?>>
                            <?= icon($item['icon']) ?><span><?= e($item['label']) ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </nav>

        <div class="sidebar-foot">
            <span><?= icon('database', 15) ?> PostgreSQL &amp; PHP</span>
            <span>Projet SGBD · ENSEIRB-MATMECA</span>
        </div>
    </aside>
    <div class="scrim" data-sidebar-close></div>

    <div class="main">
        <header class="topbar">
            <button class="icon-btn menu-btn" type="button" data-sidebar-toggle aria-label="Ouvrir le menu" aria-controls="sidebar">
                <?= icon('menu', 20) ?>
            </button>
            <h1 class="topbar-title"><?= e($title) ?></h1>

            <form class="topbar-search" method="get" action="index.php" role="search">
                <input type="hidden" name="page" value="recherche">
                <?= icon('search', 16) ?>
                <input type="search" name="q" placeholder="Adhérent, station, commune…" aria-label="Recherche rapide" autocomplete="off">
            </form>

            <button class="icon-btn" type="button" data-theme-toggle aria-label="Changer de thème" title="Thème clair / sombre">
                <span class="only-light"><?= icon('moon', 19) ?></span>
                <span class="only-dark"><?= icon('sun', 19) ?></span>
            </button>
        </header>

        <main class="content" id="content">
            <?php foreach ($alerts as $f): ?>
                <div class="alert alert-<?= e($f['type']) ?>" role="alert">
                    <?= icon($f['type'] === 'error' ? 'alert' : 'info', 18) ?>
                    <div><?= e($f['message']) ?></div>
                </div>
            <?php endforeach; ?>

            <?= $content ?>
        </main>

        <footer class="footer">
            <span><?= e($appName) ?> — gestion d'une flotte de vélos électriques en libre-service</span>
            <span><?= date('d/m/Y H:i') ?></span>
        </footer>
    </div>
</div>

<div class="toasts" aria-live="polite">
    <?php foreach ($toasts as $f): ?>
        <div class="toast toast-success" role="status">
            <?= icon('check', 18) ?><span><?= e($f['message']) ?></span>
            <button type="button" class="toast-close" aria-label="Fermer"><?= icon('x', 14) ?></button>
        </div>
    <?php endforeach; ?>
</div>

<?php if ($withMap): ?>
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
    <script src="<?= e(asset('js/map.js')) ?>"></script>
<?php endif; ?>
<script src="<?= e(asset('js/app.js')) ?>"></script>
<script src="<?= e(asset('js/forms.js')) ?>"></script>
</body>
</html>
