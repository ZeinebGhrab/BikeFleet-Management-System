#!/usr/bin/env php
<?php

declare(strict_types=1);

/**
 * Gestion du schéma en ligne de commande (remplace l'ancien create_tables.php, qui était exécutable depuis le navigateur).
 *
 *   php database/bin/migrate.php create   crée les tables, contraintes, index et triggers
 *   php database/bin/migrate.php seed     charge le jeu de données (database/insert.sql)
 *   php database/bin/migrate.php drop     supprime tout (tables, fonctions, triggers)
 *   php database/bin/migrate.php reset    drop + create + seed
 *   php database/bin/migrate.php status   nombre de lignes par table
 *
 * La connexion est lue dans config/database.php.
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Ce script s'utilise uniquement en ligne de commande.\n");
}

$root = dirname(__DIR__, 2);
$configFile = $root . '/config/database.php';
if (!is_file($configFile)) {
    fwrite(STDERR, "config/database.php introuvable : copiez config/database.example.php et complétez-le.\n");
    exit(1);
}
$c = require $configFile;

$esc = static fn(mixed $v): string => addcslashes((string) $v, "'\\");
$conn = @pg_connect(sprintf(
    "host='%s' port='%s' dbname='%s' user='%s' password='%s' connect_timeout=5",
    $esc($c['host']), $esc($c['port']), $esc($c['dbname']), $esc($c['user']), $esc($c['password'])
));
if (!$conn) {
    fwrite(STDERR, "Connexion PostgreSQL impossible.\n");
    exit(1);
}
pg_set_client_encoding($conn, 'UTF8');

/**
 * Exécute un fichier SQL complet (protocole simple : plusieurs instructions, fonctions $$ … $$ acceptées).
 * Pour insert.sql, seule la partie « données » est chargée : la section « TESTS DES TRIGGERS » qui la suit
 * (transactions annulées, échecs volontaires) se joue à la main avec psql.
 */
function runFile($conn, string $file): void
{
    $sql = file_get_contents($file);
    if ($sql === false) {
        fwrite(STDERR, "Lecture impossible : {$file}\n");
        exit(1);
    }
    if (basename($file) === 'insert.sql' && ($cut = strpos($sql, '-- TESTS DES TRIGGERS')) !== false) {
        $sql = substr($sql, 0, $cut);
    }
    if (!@pg_query($conn, $sql)) {
        fwrite(STDERR, '✗ ' . basename($file) . ' : ' . trim(pg_last_error($conn)) . "\n");
        exit(1);
    }
    echo '✓ ' . basename($file) . "\n";
}

$dir = dirname(__DIR__);
$steps = [
    'create' => ['create.sql'],
    'seed'   => ['insert.sql'],
    'drop'   => ['drop.sql'],
    'reset'  => ['drop.sql', 'create.sql', 'insert.sql'],
];

$cmd = $argv[1] ?? '';
if ($cmd === 'status') {
    foreach (['communes', 'adherents', 'stations', 'distances', 'velos', 'emprunts', 'interventions'] as $t) {
        $r = @pg_query($conn, "SELECT COUNT(*) FROM {$t}");
        printf("%-15s %s\n", $t, $r ? pg_fetch_result($r, 0, 0) : '(absente)');
    }
    exit(0);
}
if (!isset($steps[$cmd])) {
    fwrite(STDERR, "Usage : php database/bin/migrate.php [create|seed|drop|reset|status]\n");
    exit(2);
}
foreach ($steps[$cmd] as $file) {
    runFile($conn, $dir . '/' . $file);
}
