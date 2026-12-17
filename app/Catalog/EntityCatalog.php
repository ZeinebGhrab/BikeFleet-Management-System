<?php

declare(strict_types=1);

namespace App\Catalog;

/**
 * Description des tables alimentables depuis « Ajout de données ».
 * Un formulaire = une liste de champs (voir Validator pour les clés) ; l'identifiant est généré automatiquement.
 *
 *  - transform : adapte les valeurs validées avant l'INSERT (ex. assembler lat/lng en GPSStation) ;
 *  - check     : règles croisées entre champs, retourne [champ => message] ;
 *  - recent    : SQL des dernières lignes affichées à côté du formulaire.
 */
final class EntityCatalog
{
    public const MAX_RECENT = 8;

    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        static $catalog = null;
        return $catalog ??= self::build();
    }

    /** @return array<string,mixed> */
    public static function get(string $entity): array
    {
        $all = self::all();
        if (!isset($all[$entity])) {
            throw new \InvalidArgumentException("Entité inconnue : {$entity}");
        }
        return $all[$entity];
    }

    public static function exists(string $entity): bool
    {
        return isset(self::all()[$entity]);
    }

    /** Champs communs réutilisés par les opérations de gestion (inscription adhérent, création station). */
    public static function adherentFields(): array
    {
        return self::get('adherents')['fields'];
    }

    public static function stationFields(): array
    {
        return self::get('stations')['fields'];
    }

    private static function build(): array
    {
        $limit = self::MAX_RECENT;

        return [
            'communes' => [
                'label' => 'Communes', 'icon' => 'building', 'table' => 'communes', 'id' => 'idCommune',
                'hint'  => "Un nom de commune doit être unique.",
                'fields' => [
                    ['name' => 'nomCommune', 'label' => 'Nom de la commune', 'type' => 'text', 'required' => true, 'maxlength' => 255, 'placeholder' => 'Ex : Talence'],
                ],
                'recent' => "SELECT idCommune AS id, nomCommune AS commune FROM communes ORDER BY idCommune DESC LIMIT {$limit}",
                'columns' => ['id' => 'ID', 'commune' => 'Commune'],
            ],

            'adherents' => [
                'label' => 'Adhérents', 'icon' => 'users', 'table' => 'adherents', 'id' => 'idAdherent',
                'hint'  => "La date d'adhésion est enregistrée automatiquement (aujourd'hui).",
                'fields' => [
                    ['name' => 'nomAdherent', 'label' => 'Nom', 'type' => 'text', 'required' => true, 'maxlength' => 255, 'width' => 'half'],
                    ['name' => 'prenomAdherent', 'label' => 'Prénom', 'type' => 'text', 'required' => true, 'maxlength' => 255, 'width' => 'half'],
                    ['name' => 'emailAdherent', 'label' => 'E-mail', 'type' => 'email', 'required' => true, 'maxlength' => 255, 'width' => 'half', 'placeholder' => 'prenom.nom@exemple.fr'],
                    ['name' => 'telephoneAdherent', 'label' => 'Téléphone', 'type' => 'tel', 'maxlength' => 20, 'width' => 'half', 'placeholder' => '06 12 34 56 78'],
                    ['name' => 'adresseAdherent', 'label' => 'Adresse', 'type' => 'text', 'maxlength' => 255, 'placeholder' => '12 rue Sainte-Catherine'],
                    ['name' => 'idCommune', 'label' => 'Commune', 'type' => 'select', 'options' => 'communes', 'required' => true],
                ],
                'recent' => "SELECT a.idAdherent AS id, a.nomAdherent || ' ' || a.prenomAdherent AS adherent, c.nomCommune AS commune, a.dateAdhesion AS dateadhesion
                             FROM adherents a JOIN communes c ON c.idCommune = a.idCommune ORDER BY a.idAdherent DESC LIMIT {$limit}",
                'columns' => ['id' => 'ID', 'adherent' => 'Adhérent', 'commune' => 'Commune', 'dateadhesion' => 'Adhésion'],
            ],

            'stations' => [
                'label' => 'Stations', 'icon' => 'pin', 'table' => 'stations', 'id' => 'idStation',
                'hint'  => 'Les coordonnées GPS sont enregistrées sous la forme « latitude, longitude ».',
                'fields' => [
                    ['name' => 'nomStation', 'label' => 'Nom de la station', 'type' => 'text', 'required' => true, 'maxlength' => 100, 'placeholder' => 'Ex : Pessac Centre'],
                    ['name' => 'adresseStation', 'label' => 'Adresse', 'type' => 'text', 'required' => true, 'maxlength' => 255, 'placeholder' => '3 place de la Ve République'],
                    ['name' => 'lat', 'column' => 'lat', 'label' => 'Latitude', 'type' => 'decimal', 'required' => true, 'min' => -90, 'max' => 90, 'step' => '0.000001', 'width' => 'half', 'placeholder' => '44.806000'],
                    ['name' => 'lng', 'column' => 'lng', 'label' => 'Longitude', 'type' => 'decimal', 'required' => true, 'min' => -180, 'max' => 180, 'step' => '0.000001', 'width' => 'half', 'placeholder' => '-0.631000'],
                    ['name' => 'nbBornes', 'label' => 'Nombre de bornes', 'type' => 'number', 'required' => true, 'min' => 1, 'max' => 200, 'default' => 10, 'width' => 'half'],
                    ['name' => 'idCommune', 'label' => 'Commune', 'type' => 'select', 'options' => 'communes', 'required' => true, 'width' => 'half'],
                ],
                'transform' => static function (array $v): array {
                    $v['GPSStation'] = sprintf('%.6f, %.6f', (float) $v['lat'], (float) $v['lng']);
                    unset($v['lat'], $v['lng']);
                    return $v;
                },
                'recent' => "SELECT s.idStation AS id, s.nomStation AS station, c.nomCommune AS commune, s.nbBornes AS bornes
                             FROM stations s JOIN communes c ON c.idCommune = s.idCommune ORDER BY s.idStation DESC LIMIT {$limit}",
                'columns' => ['id' => 'ID', 'station' => 'Station', 'commune' => 'Commune', 'bornes' => 'Bornes'],
            ],

            'distances' => [
                'label' => 'Distances', 'icon' => 'route', 'table' => 'distances', 'id' => null,
                'hint'  => 'La paire de stations est ordonnée automatiquement (la base impose station 1 < station 2).',
                'fields' => [
                    ['name' => 'idStation1', 'label' => 'Station A', 'type' => 'select', 'options' => 'stations', 'required' => true, 'width' => 'half'],
                    ['name' => 'idStation2', 'label' => 'Station B', 'type' => 'select', 'options' => 'stations', 'required' => true, 'width' => 'half'],
                    ['name' => 'distanceKM', 'label' => 'Distance (km)', 'type' => 'decimal', 'required' => true, 'min' => 0.01, 'max' => 999, 'step' => '0.01', 'placeholder' => '3.40'],
                ],
                'check' => static fn(array $v): array => ($v['idStation1'] !== null && $v['idStation1'] === $v['idStation2'])
                    ? ['idStation2' => 'Choisissez deux stations différentes.'] : [],
                'transform' => static function (array $v): array {
                    if ((int) $v['idStation1'] > (int) $v['idStation2']) {
                        [$v['idStation1'], $v['idStation2']] = [$v['idStation2'], $v['idStation1']];
                    }
                    return $v;
                },
                'recent' => "SELECT s1.nomStation AS station_a, s2.nomStation AS station_b, d.distanceKM AS distance_km
                             FROM distances d
                             JOIN stations s1 ON s1.idStation = d.idStation1
                             JOIN stations s2 ON s2.idStation = d.idStation2
                             ORDER BY d.idStation1 DESC, d.idStation2 DESC LIMIT {$limit}",
                'columns' => ['station_a' => 'Station A', 'station_b' => 'Station B', 'distance_km' => 'Distance (km)'],
            ],

            'velos' => [
                'label' => 'Vélos', 'icon' => 'bike', 'table' => 'velos', 'id' => 'referenceVelo',
                'hint'  => "Un vélo « disponible » doit être dans une station ; un vélo « en utilisation » n'en a pas. La capacité de la station est contrôlée.",
                'fields' => [
                    ['name' => 'marqueVelo', 'label' => 'Marque', 'type' => 'text', 'required' => true, 'maxlength' => 100, 'width' => 'half', 'placeholder' => 'Giant'],
                    ['name' => 'modeleVelo', 'label' => 'Modèle', 'type' => 'text', 'required' => true, 'maxlength' => 100, 'width' => 'half', 'placeholder' => 'Escape 3'],
                    ['name' => 'etatVelo', 'label' => 'État', 'type' => 'select', 'required' => true, 'width' => 'half', 'default' => 'disponible',
                        'options' => ['disponible' => 'Disponible', 'en_utilisation' => 'En utilisation', 'en_maintenance' => 'En maintenance', 'hors_service' => 'Hors service']],
                    ['name' => 'idStation', 'label' => 'Station', 'type' => 'select', 'options' => 'stations', 'width' => 'half', 'empty' => '— Aucune —'],
                    ['name' => 'dateMiseEnService', 'label' => 'Mise en service', 'type' => 'date', 'required' => true, 'max' => 'today', 'default' => 'today', 'width' => 'third'],
                    ['name' => 'kilometrageVelo', 'label' => 'Kilométrage (km)', 'type' => 'decimal', 'min' => 0, 'step' => '0.01', 'default' => 0, 'fallback' => '0', 'width' => 'third'],
                    ['name' => 'niveauBatterie', 'label' => 'Batterie (%)', 'type' => 'number', 'required' => true, 'min' => 0, 'max' => 100, 'default' => 100, 'width' => 'third'],
                ],
                'check' => static function (array $v): array {
                    $errors = [];
                    if ($v['etatVelo'] === 'disponible' && $v['idStation'] === null) {
                        $errors['idStation'] = 'Un vélo disponible doit être affecté à une station.';
                    }
                    if ($v['etatVelo'] === 'en_utilisation' && $v['idStation'] !== null) {
                        $errors['idStation'] = "Un vélo en utilisation n'est dans aucune station.";
                    }
                    return $errors;
                },
                'recent' => "SELECT v.referenceVelo AS id, v.marqueVelo || ' ' || v.modeleVelo AS velo, v.etatVelo, v.niveauBatterie, s.nomStation AS station
                             FROM velos v LEFT JOIN stations s ON s.idStation = v.idStation ORDER BY v.referenceVelo DESC LIMIT {$limit}",
                'columns' => ['id' => 'Réf.', 'velo' => 'Vélo', 'etatvelo' => 'État', 'niveaubatterie' => 'Batterie', 'station' => 'Station'],
            ],

            'emprunts' => [
                'label' => 'Emprunts', 'icon' => 'swap', 'table' => 'emprunts', 'id' => 'idEmprunt',
                'hint'  => "La date de départ est celle de l'enregistrement. Le vélo doit être dans la station choisie, disponible et chargé à 20 % minimum.",
                'fields' => [
                    ['name' => 'idStationDepart', 'label' => 'Station de départ', 'type' => 'select', 'options' => 'stations', 'required' => true],
                    ['name' => 'referenceVelo', 'label' => 'Vélo', 'type' => 'select', 'options' => 'velosLoanable', 'required' => true,
                        'dependsOn' => 'idStationDepart', 'dependsAttr' => 'station', 'help' => 'La liste se limite aux vélos de la station choisie.'],
                    ['name' => 'idAdherent', 'label' => 'Adhérent', 'type' => 'select', 'options' => 'adherentsFree', 'required' => true,
                        'help' => 'Seuls les adhérents sans emprunt en cours sont proposés.'],
                ],
                'recent' => "SELECT e.idEmprunt AS id, e.referenceVelo AS velo, a.nomAdherent || ' ' || a.prenomAdherent AS adherent, s.nomStation AS depart,
                                    e.dateHeureDepart, e.dateHeureRetour
                             FROM emprunts e
                             JOIN adherents a ON a.idAdherent = e.idAdherent
                             JOIN stations s ON s.idStation = e.idStationDepart
                             ORDER BY e.idEmprunt DESC LIMIT {$limit}",
                'columns' => ['id' => 'ID', 'velo' => 'Vélo', 'adherent' => 'Adhérent', 'depart' => 'Départ', 'dateheuredepart' => 'Le', 'dateheureretour' => 'Retour'],
            ],

            'interventions' => [
                'label' => 'Interventions', 'icon' => 'wrench', 'table' => 'interventions', 'id' => 'idIntervention',
                'hint'  => "La date du jour est utilisée ; l'intervention démarre « en cours » et place le vélo en maintenance.",
                'fields' => [
                    ['name' => 'referenceVelo', 'label' => 'Vélo concerné', 'type' => 'select', 'options' => 'velosMaintenance', 'required' => true],
                    ['name' => 'natureIntervention', 'label' => "Nature de l'intervention", 'type' => 'text', 'required' => true, 'maxlength' => 255, 'placeholder' => 'Réglage des freins'],
                    ['name' => 'dureeIntervention', 'label' => 'Durée estimée (heures)', 'type' => 'hours', 'min' => 0, 'step' => '0.25', 'placeholder' => '1.5'],
                ],
                'recent' => "SELECT i.idIntervention AS id, i.referenceVelo AS velo, i.natureIntervention AS nature, i.dateIntervention, i.dureeIntervention, i.terminee
                             FROM interventions i ORDER BY i.idIntervention DESC LIMIT {$limit}",
                'columns' => ['id' => 'ID', 'velo' => 'Vélo', 'nature' => 'Nature', 'dateintervention' => 'Date', 'dureeintervention' => 'Durée', 'terminee' => 'Statut'],
            ],
        ];
    }
}
