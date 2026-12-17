<?php

/**
 * À copier en paths.php si le dossier public/ est déployé SEUL dans le répertoire web
 * (le reste du projet — app/, config/ — restant hors de portée du navigateur).
 *
 * Exemple ENSEIRB : public/* est envoyé dans data/www, et app/ + config/ dans data/velometropole.
 */
return dirname(__DIR__) . '/velometropole';
