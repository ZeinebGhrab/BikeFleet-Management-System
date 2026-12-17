<?php

declare(strict_types=1);

namespace App\Core;

use RuntimeException;

/**
 * Erreur remontée par PostgreSQL, avec un message lisible pour l'utilisateur.
 *
 * Les triggers du projet lèvent des exceptions en français sans accents
 * ("Le velo n'est pas disponible") : on les remet en forme ici pour que
 * l'interface n'affiche jamais un message brut "ERROR: ... CONTEXT: PL/pgSQL".
 */
final class DatabaseException extends RuntimeException
{
    /** Messages des contraintes nommées dans create.sql (noms en minuscules chez PostgreSQL). */
    private const CONSTRAINTS = [
        'uq_velo_emprunt_actif'      => 'Ce vélo a déjà un emprunt en cours.',
        'uq_adherent_emprunt_actif'  => 'Cet adhérent a déjà un emprunt en cours.',
        'adherents_emailadherent_key'     => 'Cette adresse e-mail est déjà utilisée par un autre adhérent.',
        'adherents_telephoneadherent_key' => 'Ce numéro de téléphone est déjà utilisé par un autre adhérent.',
        'communes_nomcommune_key'    => 'Une commune porte déjà ce nom.',
        'ck_velo_etat'               => "L'état du vélo doit être : disponible, en utilisation, en maintenance ou hors service.",
        'ck_velo_batterie'           => 'Le niveau de batterie doit être compris entre 0 et 100 %.',
        'ck_velo_kilometrage'        => 'Le kilométrage ne peut pas être négatif.',
        'ck_velo_date'               => 'La date de mise en service ne peut pas être dans le futur.',
        'ck_velo_localisation'       => "Incohérence état / station : un vélo disponible doit être dans une station, un vélo en utilisation n'en a pas.",
        'ck_station_nbbornes'        => 'Une station doit avoir au moins une borne.',
        'ck_distance_positive'       => "Les deux stations doivent être différentes et la distance strictement positive.",
        'ck_date_adhesion'           => "La date d'adhésion ne peut pas être dans le futur.",
        'ck_duree_intervention'      => 'La durée ne peut pas être négative.',
        'ck_emprunt_dates'           => 'La date de retour doit être postérieure au départ.',
        'ck_emprunt_distance'        => 'La distance doit être renseignée (et positive) pour un emprunt terminé.',
    ];

    /** Messages des RAISE EXCEPTION des triggers (motif => remplacement). */
    private const TRIGGERS = [
        '/^Station inexistante/i'                          => 'Station inexistante.',
        '/^Station (\d+) pleine : capacite maximale = (\d+)/i' => 'La station #$1 est pleine (capacité maximale : $2 vélos).',
        '/^Modification impossible : (\d+) velos presents pour une capacite de (\d+)/i'
            => 'Réduction impossible : $1 vélos sont présents dans la station, pour une nouvelle capacité de $2 bornes.',
        "/^Le velo n'est pas disponible/i"                 => "Ce vélo n'est pas disponible.",
        '/^Le velo ne se trouve pas dans cette station/i'  => 'Ce vélo ne se trouve pas dans la station de départ choisie.',
        '/^Batterie insuffisante \((\d+)\)/i'              => 'Batterie insuffisante ($1 %) : 20 % minimum pour partir.',
        '/^Velo inexistant/i'                              => 'Vélo inexistant.',
        '/^Impossible : le velo est actuellement utilise/i' => "Impossible : ce vélo est actuellement en cours d'utilisation.",
        '/^Impossible de modifier un emprunt deja termine/i' => 'Cet emprunt est déjà terminé : il ne peut plus être modifié.',
        '/^Un emprunt actif ne peut etre modifie que lors du retour/i' => "Un emprunt en cours ne peut être modifié que lors de son retour.",
        '/^La date de retour doit etre posterieure/i'      => 'La date de retour doit être postérieure au départ.',
        '/^La date de retour ne peut pas etre dans le futur/i' => 'La date de retour ne peut pas être dans le futur.',
        '/^La date de depart ne peut pas etre dans le futur/i' => 'La date de départ ne peut pas être dans le futur.',
        "/^La date de l'intervention ne peut pas etre dans le futur/i" => "La date de l'intervention ne peut pas être dans le futur.",
        '/^Impossible de restituer le velo/i'              => "Impossible de restituer ce vélo : son état est incohérent.",
    ];

    public static function fromPostgres(string $raw): self
    {
        return new self(self::humanize($raw));
    }

    public static function humanize(string $raw): string
    {
        // Première ligne utile : "ERROR:  message" (on ignore CONTEXT / DETAIL / HINT).
        $first = trim(explode("\n", trim($raw))[0] ?? '');
        $msg = trim((string) preg_replace('/^(ERROR|ERREUR):\s*/i', '', $first));

        foreach (self::TRIGGERS as $pattern => $replacement) {
            if (preg_match($pattern, $msg)) {
                return (string) preg_replace($pattern, $replacement, $msg);
            }
        }

        if (preg_match('/violates (?:unique|check) constraint "([^"]+)"/', $msg, $m)) {
            return self::CONSTRAINTS[strtolower($m[1])]
                ?? 'Une contrainte de la base de données est violée (' . $m[1] . ').';
        }
        if (str_contains($msg, 'duplicate key value')) {
            return 'Cet identifiant existe déjà.';
        }
        if (preg_match('/violates foreign key constraint "([^"]+)"/', $msg, $m)) {
            return str_contains($msg, 'is still referenced')
                ? "Suppression impossible : cet élément est encore utilisé ailleurs (historique d'emprunts, vélos, stations…)."
                : "Référence invalide : l'élément lié (commune, station, adhérent ou vélo) n'existe pas.";
        }
        if (str_contains($msg, 'violates not-null constraint')) {
            return 'Un champ obligatoire est vide.';
        }
        if (preg_match('/invalid input syntax for type (\w+)/', $msg, $m)) {
            return 'Format de saisie invalide (type attendu : ' . $m[1] . ').';
        }
        if (str_contains($msg, 'out of range')) {
            return 'Une valeur saisie est hors limites.';
        }

        return $msg !== '' ? $msg : 'Erreur inattendue de la base de données.';
    }
}
