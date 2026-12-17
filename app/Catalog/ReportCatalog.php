<?php

declare(strict_types=1);

namespace App\Catalog;

/**
 * Requêtes de consultation et de statistiques (équivalent de sql/select.sql).
 *
 * Clés d'une requête : kind (consultation|statistique), title, description, sql ($1, $2… = paramètres dans l'ordre),
 * columns (colonne SQL en minuscules => libellé), params (liste de paramètres de formulaire).
 * Types de paramètres : select (options = jeu d'OptionRepository), date, month ; "default" pour date/month :
 * 'latest' = période du dernier emprunt enregistré.
 */
final class ReportCatalog
{
    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        static $reports = null;
        return $reports ??= self::build();
    }

    public static function find(string $key): ?array
    {
        return self::all()[$key] ?? null;
    }

    /** @return array<string,array<string,mixed>> uniquement les requêtes d'un type */
    public static function ofKind(string $kind): array
    {
        return array_filter(self::all(), static fn(array $r): bool => $r['kind'] === $kind);
    }

    private static function build(): array
    {
        return [
            // ───────────────────────── Consultations ─────────────────────────
            'stations_commune' => [
                'kind' => 'consultation', 'icon' => 'pin',
                'title' => "Stations d'une commune",
                'description' => 'Capacité, vélos présents et places disponibles de chaque station de la commune.',
                'sql' => 'SELECT s.idStation, s.nomStation, s.nbBornes,
                                 COUNT(v.referenceVelo) AS nbVelos,
                                 s.nbBornes - COUNT(v.referenceVelo) AS nbPlacesDisponibles
                          FROM stations s
                          LEFT JOIN velos v ON v.idStation = s.idStation
                          WHERE s.idCommune = $1
                          GROUP BY s.idStation, s.nomStation, s.nbBornes
                          ORDER BY s.idStation',
                'columns' => ['idstation' => 'ID', 'nomstation' => 'Station', 'nbbornes' => 'Capacité',
                              'nbvelos' => 'Vélos présents', 'nbplacesdisponibles' => 'Places disponibles'],
                'params' => [['name' => 'commune_id', 'label' => 'Commune', 'type' => 'select', 'options' => 'communes']],
            ],
            'velos_station' => [
                'kind' => 'consultation', 'icon' => 'bike',
                'title' => "Vélos disponibles d'une station",
                'description' => 'Classés par niveau de batterie décroissant.',
                'sql' => "SELECT referenceVelo, marqueVelo, modeleVelo, niveauBatterie, kilometrageVelo
                          FROM velos
                          WHERE idStation = $1 AND etatVelo = 'disponible'
                          ORDER BY niveauBatterie DESC, referenceVelo",
                'columns' => ['referencevelo' => 'Référence', 'marquevelo' => 'Marque', 'modelevelo' => 'Modèle',
                              'niveaubatterie' => 'Batterie', 'kilometragevelo' => 'Kilométrage (km)'],
                'params' => [['name' => 'station_id', 'label' => 'Station', 'type' => 'select', 'options' => 'stations']],
            ],
            'stations_dispo' => [
                'kind' => 'consultation', 'icon' => 'battery',
                'title' => 'Stations bien approvisionnées',
                'description' => 'Au moins 2 vélos disponibles avec une batterie supérieure à 50 %.',
                'sql' => "SELECT s.idStation, s.nomStation, c.nomCommune, COUNT(v.referenceVelo) AS nbVelosDispo
                          FROM stations s
                          JOIN communes c ON c.idCommune = s.idCommune
                          JOIN velos v ON v.idStation = s.idStation
                          WHERE v.niveauBatterie > 50 AND v.etatVelo = 'disponible'
                          GROUP BY s.idStation, s.nomStation, c.nomCommune
                          HAVING COUNT(v.referenceVelo) >= 2
                          ORDER BY s.idStation",
                'columns' => ['idstation' => 'ID', 'nomstation' => 'Station', 'nomcommune' => 'Commune', 'nbvelosdispo' => 'Vélos > 50 %'],
                'params' => [],
            ],
            'emprunts_en_cours' => [
                'kind' => 'consultation', 'icon' => 'swap',
                'title' => 'Vélos actuellement en circulation',
                'description' => 'Emprunts non terminés, du plus récent au plus ancien.',
                'sql' => "SELECT e.referenceVelo, v.marqueVelo, v.modeleVelo,
                                 s.nomStation AS stationDepart,
                                 a.prenomAdherent || ' ' || a.nomAdherent AS adherent,
                                 e.dateHeureDepart
                          FROM emprunts e
                          JOIN velos v ON v.referenceVelo = e.referenceVelo
                          JOIN stations s ON s.idStation = e.idStationDepart
                          JOIN adherents a ON a.idAdherent = e.idAdherent
                          WHERE e.dateHeureRetour IS NULL
                          ORDER BY e.dateHeureDepart DESC",
                'columns' => ['referencevelo' => 'Réf. vélo', 'marquevelo' => 'Marque', 'modelevelo' => 'Modèle',
                              'stationdepart' => 'Station de départ', 'adherent' => 'Adhérent', 'dateheuredepart' => "Début de l'emprunt"],
                'params' => [],
            ],
            'emprunts_adherent' => [
                'kind' => 'consultation', 'icon' => 'users',
                'title' => "Historique d'un adhérent",
                'description' => "Tous les trajets d'un adhérent, du plus récent au plus ancien.",
                'sql' => 'SELECT e.referenceVelo, s_dep.nomStation AS stationDepart, s_ret.nomStation AS stationRetour,
                                 e.dateHeureDepart, e.dateHeureRetour, e.distance
                          FROM emprunts e
                          JOIN stations s_dep ON s_dep.idStation = e.idStationDepart
                          LEFT JOIN stations s_ret ON s_ret.idStation = e.idStationRetour
                          WHERE e.idAdherent = $1
                          ORDER BY e.dateHeureDepart DESC',
                'columns' => ['referencevelo' => 'Réf. vélo', 'stationdepart' => 'Station départ', 'stationretour' => 'Station arrivée',
                              'dateheuredepart' => 'Départ', 'dateheureretour' => 'Retour', 'distance' => 'Distance (km)'],
                'params' => [['name' => 'adherent_id', 'label' => 'Adhérent', 'type' => 'select', 'options' => 'adherents']],
            ],
            'adherents_multi' => [
                'kind' => 'consultation', 'icon' => 'users',
                'title' => 'Adhérents multi-vélos',
                'description' => 'Adhérents ayant emprunté au moins 2 vélos différents le même jour.',
                'sql' => 'SELECT DISTINCT a.idAdherent, a.nomAdherent, a.prenomAdherent, a.emailAdherent
                          FROM adherents a
                          JOIN emprunts e ON e.idAdherent = a.idAdherent
                          GROUP BY a.idAdherent, a.nomAdherent, a.prenomAdherent, a.emailAdherent, DATE(e.dateHeureDepart)
                          HAVING COUNT(DISTINCT e.referenceVelo) >= 2
                          ORDER BY a.idAdherent',
                'columns' => ['idadherent' => 'ID', 'nomadherent' => 'Nom', 'prenomadherent' => 'Prénom', 'emailadherent' => 'E-mail'],
                'params' => [],
            ],
            'velos_jamais' => [
                'kind' => 'consultation', 'icon' => 'bike',
                'title' => 'Vélos jamais empruntés',
                'description' => "Vélos de la flotte qui n'apparaissent dans aucun emprunt (EXCEPT).",
                'sql' => 'SELECT v.referenceVelo, v.marqueVelo, v.modeleVelo, v.etatVelo, s.nomStation
                          FROM velos v
                          LEFT JOIN stations s ON s.idStation = v.idStation
                          WHERE v.referenceVelo IN (
                              SELECT referenceVelo FROM velos
                              EXCEPT
                              SELECT referenceVelo FROM emprunts
                          )
                          ORDER BY v.referenceVelo',
                'columns' => ['referencevelo' => 'Réf. vélo', 'marquevelo' => 'Marque', 'modelevelo' => 'Modèle',
                              'etatvelo' => 'État', 'nomstation' => 'Station actuelle'],
                'params' => [],
            ],
            'maintenance_recente' => [
                'kind' => 'consultation', 'icon' => 'wrench',
                'title' => 'Vélos en maintenance',
                'description' => 'Pour chaque vélo en maintenance, sa dernière intervention (DISTINCT ON).',
                'sql' => "SELECT DISTINCT ON (v.referenceVelo)
                                 v.referenceVelo, v.marqueVelo, v.modeleVelo,
                                 i.dateIntervention, i.natureIntervention, i.dureeIntervention, i.terminee
                          FROM velos v
                          LEFT JOIN interventions i ON i.referenceVelo = v.referenceVelo
                          WHERE v.etatVelo = 'en_maintenance'
                          ORDER BY v.referenceVelo, i.dateIntervention DESC NULLS LAST, i.idIntervention DESC NULLS LAST",
                'columns' => ['referencevelo' => 'Réf. vélo', 'marquevelo' => 'Marque', 'modelevelo' => 'Modèle',
                              'dateintervention' => 'Date', 'natureintervention' => 'Nature', 'dureeintervention' => 'Durée', 'terminee' => 'Statut'],
                'params' => [],
            ],

            // ───────────────────────── Statistiques ─────────────────────────
            'stats_utilisation' => [
                'kind' => 'statistique', 'icon' => 'chart',
                'title' => 'Utilisation des vélos (30 jours)',
                'description' => "Nombre d'emprunts et d'adhérents distincts par vélo sur les 30 derniers jours.",
                'sql' => "SELECT v.referenceVelo, v.marqueVelo, v.modeleVelo,
                                 COUNT(e.idEmprunt) AS nb_emprunts_30j,
                                 COUNT(DISTINCT e.idAdherent) AS nb_adherents_distincts
                          FROM velos v
                          LEFT JOIN emprunts e ON e.referenceVelo = v.referenceVelo
                                              AND e.dateHeureDepart >= CURRENT_DATE - INTERVAL '30 days'
                          GROUP BY v.referenceVelo, v.marqueVelo, v.modeleVelo
                          ORDER BY nb_emprunts_30j DESC, v.referenceVelo",
                'columns' => ['referencevelo' => 'Réf. vélo', 'marquevelo' => 'Marque', 'modelevelo' => 'Modèle',
                              'nb_emprunts_30j' => 'Emprunts (30 j)', 'nb_adherents_distincts' => 'Adhérents distincts'],
                'params' => [],
                'bar' => 'nb_emprunts_30j',
            ],
            'stats_distances' => [
                'kind' => 'statistique', 'icon' => 'route',
                'title' => 'Distances par vélo sur une semaine',
                'description' => 'Distance totale et moyenne des trajets terminés, pour la semaine commençant à la date choisie.',
                'sql' => "SELECT e.referenceVelo, v.marqueVelo, v.modeleVelo,
                                 COALESCE(SUM(e.distance), 0) AS distance_totale_km,
                                 ROUND(COALESCE(AVG(e.distance), 0), 2) AS distance_moyenne_km
                          FROM emprunts e
                          JOIN velos v ON v.referenceVelo = e.referenceVelo
                          WHERE e.dateHeureDepart >= $1::date
                            AND e.dateHeureDepart < $1::date + INTERVAL '1 week'
                            AND e.dateHeureRetour IS NOT NULL
                          GROUP BY e.referenceVelo, v.marqueVelo, v.modeleVelo
                          ORDER BY e.referenceVelo",
                'columns' => ['referencevelo' => 'Réf. vélo', 'marquevelo' => 'Marque', 'modelevelo' => 'Modèle',
                              'distance_totale_km' => 'Distance totale (km)', 'distance_moyenne_km' => 'Distance moyenne (km)'],
                'params' => [['name' => 'debut_semaine', 'label' => 'Début de semaine', 'type' => 'date', 'default' => 'latest']],
                'bar' => 'distance_totale_km',
            ],
            'stats_velos_forts' => [
                'kind' => 'statistique', 'icon' => 'zap',
                'title' => 'Vélos fortement utilisés',
                'description' => 'Au moins 10 trajets terminés sur les 30 derniers jours.',
                'sql' => "SELECT v.referenceVelo, v.marqueVelo, v.modeleVelo, COUNT(e.idEmprunt) AS nb_trajets
                          FROM velos v
                          JOIN emprunts e ON v.referenceVelo = e.referenceVelo
                          WHERE e.dateHeureDepart >= CURRENT_DATE - INTERVAL '30 days'
                            AND e.dateHeureRetour IS NOT NULL
                          GROUP BY v.referenceVelo, v.marqueVelo, v.modeleVelo
                          HAVING COUNT(e.idEmprunt) >= 10
                          ORDER BY nb_trajets DESC",
                'columns' => ['referencevelo' => 'Réf. vélo', 'marquevelo' => 'Marque', 'modelevelo' => 'Modèle', 'nb_trajets' => 'Trajets (30 j)'],
                'params' => [],
                'bar' => 'nb_trajets',
            ],
            'stats_frequentation' => [
                'kind' => 'statistique', 'icon' => 'pin',
                'title' => 'Fréquentation des stations',
                'description' => "Départs et arrivées de chaque station sur un mois donné.",
                'sql' => "SELECT s.nomStation,
                                 (SELECT COUNT(*) FROM emprunts e
                                   WHERE e.idStationDepart = s.idStation
                                     AND e.dateHeureDepart >= $1::date
                                     AND e.dateHeureDepart < $1::date + INTERVAL '1 month') AS nb_departs,
                                 (SELECT COUNT(*) FROM emprunts e
                                   WHERE e.idStationRetour = s.idStation
                                     AND e.dateHeureRetour >= $1::date
                                     AND e.dateHeureRetour < $1::date + INTERVAL '1 month') AS nb_arrivees
                          FROM stations s
                          ORDER BY s.nomStation",
                'columns' => ['nomstation' => 'Station', 'nb_departs' => 'Départs', 'nb_arrivees' => 'Arrivées'],
                'params' => [['name' => 'mois', 'label' => 'Mois', 'type' => 'month', 'default' => 'latest']],
                'bar' => 'nb_departs',
            ],
            'stats_maintenance' => [
                'kind' => 'statistique', 'icon' => 'wrench',
                'title' => "Maintenance sur l'année écoulée",
                'description' => "Nombre d'interventions et durée totale d'indisponibilité par vélo.",
                'sql' => "SELECT v.referenceVelo, v.marqueVelo, v.modeleVelo,
                                 COUNT(i.idIntervention) AS nb_interventions,
                                 SUM(i.dureeIntervention) AS duree_totale_indisponibilite
                          FROM velos v
                          JOIN interventions i ON v.referenceVelo = i.referenceVelo
                          WHERE i.dateIntervention >= CURRENT_DATE - INTERVAL '1 year'
                          GROUP BY v.referenceVelo, v.marqueVelo, v.modeleVelo
                          ORDER BY nb_interventions DESC",
                'columns' => ['referencevelo' => 'Réf. vélo', 'marquevelo' => 'Marque', 'modelevelo' => 'Modèle',
                              'nb_interventions' => 'Interventions', 'duree_totale_indisponibilite' => 'Durée totale'],
                'params' => [],
                'bar' => 'nb_interventions',
            ],
            'stats_classement' => [
                'kind' => 'statistique', 'icon' => 'chart',
                'title' => 'Top 3 des stations par commune',
                'description' => 'Classement par nombre de départs sur 30 jours (fonction de fenêtre RANK).',
                'sql' => "WITH departs AS (
                              SELECT s.idCommune, s.nomStation, COUNT(*) AS nb_departs
                              FROM emprunts e
                              JOIN stations s ON s.idStation = e.idStationDepart
                              WHERE e.dateHeureDepart >= CURRENT_DATE - INTERVAL '30 days'
                              GROUP BY s.idCommune, s.idStation, s.nomStation
                          ),
                          classement AS (
                              SELECT d.*, RANK() OVER (PARTITION BY d.idCommune ORDER BY d.nb_departs DESC) AS rang
                              FROM departs d
                          )
                          SELECT c.nomCommune, cl.rang, cl.nomStation, cl.nb_departs
                          FROM classement cl
                          JOIN communes c ON c.idCommune = cl.idCommune
                          WHERE cl.rang <= 3
                          ORDER BY c.nomCommune, cl.rang, cl.nomStation",
                'columns' => ['nomcommune' => 'Commune', 'rang' => 'Rang', 'nomstation' => 'Station', 'nb_departs' => 'Départs (30 j)'],
                'params' => [],
                'bar' => 'nb_departs',
            ],
        ];
    }
}
