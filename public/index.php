<?php

declare(strict_types=1);

/**
 * Point d'entrée unique de l'application (front controller).
 *
 * Déploiement « tout dans le dossier web » : rien à faire, APP_ROOT = dossier parent de public/.
 * Déploiement « public/ seul dans le dossier web » (recommandé, voir README) : créer public/paths.php
 * (copie de paths.example.php) qui retourne le chemin du dossier contenant app/ et config/.
 */

$root = is_file(__DIR__ . '/paths.php') ? (string) require __DIR__ . '/paths.php' : dirname(__DIR__);
define('APP_ROOT', rtrim($root, '/'));

require APP_ROOT . '/app/bootstrap.php';

App\Core\Application::run();
