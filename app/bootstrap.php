<?php

declare(strict_types=1);

/**
 * Amorçage : constantes, autoloader PSR-4 (namespace App\ → dossier app/), configuration, fonctions utilitaires.
 * APP_ROOT est défini par public/index.php.
 */

spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $file = APP_ROOT . '/app/' . str_replace('\\', '/', substr($class, 4)) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

require APP_ROOT . '/app/helpers.php';

App\Core\Config::setDirectory(APP_ROOT . '/config');
date_default_timezone_set((string) App\Core\Config::get('app.timezone', 'Europe/Paris'));
mb_internal_encoding('UTF-8');

if (App\Core\Config::get('app.debug', false)) {
    ini_set('display_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
}
