<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/**
 * Jeux d'options pour les listes déroulantes (au lieu de saisir des identifiants à la main).
 * Chaque méthode retourne une liste normalisée :
 *   ['id' => string, 'label' => string, 'data' => [attr => valeur] (optionnel), 'disabled' => bool (optionnel)]
 * Les catalogues y font référence par le nom de la méthode (ex. 'stations', 'velosLoanable').
 */
final class OptionRepository
{
    private const SETS = [
        'communes', 'stations', 'stationsFree', 'adherents', 'adherentsFree', 'adherentsDeletable',
        'velosAvailable', 'velosLoanable', 'velosMaintenance', 'empruntsActifs', 'interventionsOuvertes',
    ];

    public function __construct(private Database $db)
    {
    }

    /**
     * Charge uniquement les jeux référencés par une liste de champs.
     * @param list<array<string,mixed>> $fields
     * @return array<string,list<array<string,mixed>>>
     */
    public function forFields(array $fields): array
    {
        $sets = [];
        foreach ($fields as $f) {
            $key = $f['options'] ?? null;
            if (is_string($key) && in_array($key, self::SETS, true) && !isset($sets[$key])) {
                $sets[$key] = $this->{$key}();
            }
        }
        return $sets;
    }

    public function communes(): array
    {
        return $this->map($this->db->all('SELECT idCommune AS id, nomCommune AS label FROM communes ORDER BY nomCommune'));
    }

    public function stations(): array
    {
        return $this->map($this->db->all('SELECT idStation AS id, nomStation AS label FROM stations ORDER BY nomStation'));
    }

    /** Stations avec leurs places libres (les stations pleines sont désactivées). */
    public function stationsFree(): array
    {
        $rows = $this->db->all(
            'SELECT s.idStation AS id, s.nomStation AS nom, s.nbBornes - COUNT(v.referenceVelo) AS libres
             FROM stations s
             LEFT JOIN velos v ON v.idStation = s.idStation
             GROUP BY s.idStation, s.nomStation, s.nbBornes
             ORDER BY s.nomStation'
        );
        return array_map(static function (array $r): array {
            $libres = (int) $r['libres'];
            return [
                'id'       => $r['id'],
                'label'    => $r['nom'] . ' — ' . ($libres > 0 ? $libres . ' place' . ($libres > 1 ? 's' : '') . ' libre' . ($libres > 1 ? 's' : '') : 'complète'),
                'disabled' => $libres <= 0,
                'data'     => ['free' => (string) max(0, $libres)],
            ];
        }, $rows);
    }

    public function adherents(): array
    {
        return $this->adherentRows('');
    }

    /** Adhérents sans emprunt en cours (un seul emprunt actif autorisé par adhérent). */
    public function adherentsFree(): array
    {
        return $this->adherentRows(
            'WHERE NOT EXISTS (SELECT 1 FROM emprunts e WHERE e.idAdherent = a.idAdherent AND e.dateHeureRetour IS NULL)'
        );
    }

    /** Adhérents n'ayant jamais emprunté (seuls supprimables). */
    public function adherentsDeletable(): array
    {
        return $this->adherentRows('WHERE NOT EXISTS (SELECT 1 FROM emprunts e WHERE e.idAdherent = a.idAdherent)');
    }

    public function velosAvailable(): array
    {
        return $this->velos("v.etatVelo = 'disponible'");
    }

    /** Vélos disponibles avec batterie ≥ 20 % (seuil imposé par le trigger de départ). */
    public function velosLoanable(): array
    {
        return $this->velos("v.etatVelo = 'disponible' AND v.niveauBatterie >= 20");
    }

    public function velosMaintenance(): array
    {
        return $this->velos("v.etatVelo <> 'en_utilisation'", true);
    }

    public function empruntsActifs(): array
    {
        $rows = $this->db->all(
            "SELECT e.idEmprunt AS id, e.referenceVelo AS velo, e.idStationDepart AS depart,
                    a.prenomAdherent || ' ' || a.nomAdherent AS adherent, s.nomStation AS station
             FROM emprunts e
             JOIN adherents a ON a.idAdherent = e.idAdherent
             JOIN stations s ON s.idStation = e.idStationDepart
             WHERE e.dateHeureRetour IS NULL
             ORDER BY e.idEmprunt DESC"
        );
        return array_map(static fn(array $r): array => [
            'id'    => $r['id'],
            'label' => "#{$r['id']} — Vélo #{$r['velo']} · {$r['adherent']} (parti de {$r['station']})",
            'data'  => ['depart' => $r['depart'], 'velo' => $r['velo']],
        ], $rows);
    }

    public function interventionsOuvertes(): array
    {
        $rows = $this->db->all(
            'SELECT idIntervention AS id, referenceVelo AS velo, natureIntervention AS nature, dateIntervention AS date
             FROM interventions WHERE terminee = FALSE ORDER BY dateIntervention DESC, idIntervention DESC'
        );
        return array_map(static fn(array $r): array => [
            'id'    => $r['id'],
            'label' => "#{$r['id']} — Vélo #{$r['velo']} · {$r['nature']} (" . date('d/m/Y', strtotime((string) $r['date'])) . ')',
        ], $rows);
    }

    /** @return list<array<string,mixed>> */
    private function adherentRows(string $where): array
    {
        $rows = $this->db->all(
            "SELECT a.idAdherent AS id, a.nomAdherent AS nom, a.prenomAdherent AS prenom
             FROM adherents a {$where} ORDER BY a.nomAdherent, a.prenomAdherent"
        );
        return array_map(static fn(array $r): array => [
            'id'    => $r['id'],
            'label' => "{$r['nom']} {$r['prenom']} (#{$r['id']})",
        ], $rows);
    }

    /** @return list<array<string,mixed>> */
    private function velos(string $where, bool $withState = false): array
    {
        $rows = $this->db->all(
            "SELECT v.referenceVelo AS id, v.marqueVelo AS marque, v.modeleVelo AS modele, v.niveauBatterie AS bat,
                    v.etatVelo AS etat, v.idStation AS station_id, s.nomStation AS station
             FROM velos v LEFT JOIN stations s ON s.idStation = v.idStation
             WHERE {$where} ORDER BY v.referenceVelo"
        );
        return array_map(static function (array $r) use ($withState): array {
            $suffix = $withState
                ? ' · ' . \App\Support\Format::stateLabel((string) $r['etat'])
                : ' · ' . $r['bat'] . ' %' . ($r['station'] ? ' · ' . $r['station'] : '');
            return [
                'id'    => $r['id'],
                'label' => "#{$r['id']} — {$r['marque']} {$r['modele']}" . $suffix,
                'data'  => ['station' => (string) $r['station_id'], 'battery' => $r['bat']],
            ];
        }, $rows);
    }

    /** @param list<array<string,string|null>> $rows */
    private function map(array $rows): array
    {
        return array_map(static fn(array $r): array => ['id' => (string) $r['id'], 'label' => (string) $r['label']], $rows);
    }
}
