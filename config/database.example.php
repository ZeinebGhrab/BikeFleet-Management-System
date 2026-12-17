<?php

/**
 * Connexion PostgreSQL.
 * Copier ce fichier en config/database.php (ignoré par git) et le compléter.
 * Sur le serveur de l'ENSEIRB : base, utilisateur = votre login.
 * Chaque valeur peut aussi venir d'une variable d'environnement (DB_HOST, DB_PORT, DB_NAME, DB_USER, DB_PASSWORD).
 */

$login = 'monlogin'; // À compléter

return [
    'host'     => getenv('DB_HOST') ?: 'localhost',
    'port'     => getenv('DB_PORT') ?: 5432,
    'dbname'   => getenv('DB_NAME') ?: $login,
    'user'     => getenv('DB_USER') ?: $login,
    'password' => getenv('DB_PASSWORD') ?: '', // À compléter
];
