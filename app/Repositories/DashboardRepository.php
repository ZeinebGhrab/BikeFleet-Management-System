<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Indicateurs et alertes du tableau de bord. */
final class DashboardRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return array<string,int> */
    public function kpis(): array
    {
        $r = $this->db->one(
            "SELECT
                (SELECT COUNT(*) FROM communes) AS communes,
                (SELECT COUNT(*) FROM stations) AS stations,
                (SELECT COALESCE(SUM(nbBornes), 0) FROM stations) AS bornes,
                (SELECT COUNT(*) FROM adherents) AS adherents,
                (SELECT COUNT(*) FROM velos) AS velos,
                (SELECT COUNT(*) FROM velos WHERE etatVelo = 'disponible') AS dispo,
                (SELECT COUNT(*) FROM velos WHERE idStation IS NOT NULL) AS en_station,
                (SELECT COUNT(*) FROM emprunts WHERE dateHeureRetour IS NULL) AS en_cours,
                (SELECT COALESCE(ROUND(AVG(niveauBatterie)), 0) FROM velos WHERE etatVelo = 'disponible') AS batterie_moy,
                (SELECT COUNT(*) FROM interventions WHERE terminee = FALSE) AS interventions"
        ) ?? [];
        return array_map('intval', $r);
    }

    /** 12 derniers mois d'activité (se terminant au mois du dernier emprunt), mois sans emprunt = 0. */
    public function monthlyLoans(): array
    {
        $rows = $this->db->all(
            "WITH mx AS (SELECT date_trunc('month', MAX(dateHeureDepart)) AS m FROM emprunts)
             SELECT to_char(g, 'YYYY-MM') AS ym, COALESCE(c.n, 0) AS n
             FROM mx
             CROSS JOIN LATERAL generate_series(mx.m - INTERVAL '11 months', mx.m, INTERVAL '1 month') g
             LEFT JOIN (SELECT date_trunc('month', dateHeureDepart) AS m, COUNT(*) AS n FROM emprunts GROUP BY 1) c ON c.m = g
             ORDER BY g"
        );
        static $months = ['01' => 'janv.', '02' => 'févr.', '03' => 'mars', '04' => 'avr.', '05' => 'mai', '06' => 'juin',
                          '07' => 'juil.', '08' => 'août', '09' => 'sept.', '10' => 'oct.', '11' => 'nov.', '12' => 'déc.'];
        return array_map(static function (array $r) use ($months): array {
            [$y, $m] = explode('-', (string) $r['ym']);
            return ['label' => $months[$m] . ' ' . substr($y, 2), 'value' => (int) $r['n']];
        }, $rows);
    }

    /** @return list<array{label:string,value:int,hint:string}> */
    public function topStations(int $limit = 5): array
    {
        $rows = $this->db->all(
            'SELECT s.nomStation AS nom, c.nomCommune AS commune, COUNT(e.idEmprunt) AS n
             FROM stations s
             JOIN communes c ON c.idCommune = s.idCommune
             JOIN emprunts e ON e.idStationDepart = s.idStation
             GROUP BY s.idStation, s.nomStation, c.nomCommune
             ORDER BY n DESC, s.nomStation
             LIMIT $1',
            [$limit]
        );
        return array_map(static fn(array $r): array => [
            'label' => (string) $r['nom'], 'value' => (int) $r['n'], 'hint' => (string) $r['commune'],
        ], $rows);
    }

    /** Vélos disponibles mais non empruntables (< 20 %). @return list<array<string,string|null>> */
    public function lowBattery(): array
    {
        return $this->db->all(
            "SELECT v.referenceVelo AS ref, v.marqueVelo || ' ' || v.modeleVelo AS modele,
                    v.niveauBatterie AS batterie, s.nomStation AS station, v.idStation AS station_id
             FROM velos v LEFT JOIN stations s ON s.idStation = v.idStation
             WHERE v.etatVelo = 'disponible' AND v.niveauBatterie < 20
             ORDER BY v.niveauBatterie, v.referenceVelo"
        );
    }

    /** Stations sans vélo prêt à partir (0 vélo disponible avec ≥ 20 % de batterie). @return list<array<string,string|null>> */
    public function emptyStations(): array
    {
        return $this->db->all(
            "SELECT s.idStation AS id, s.nomStation AS nom, c.nomCommune AS commune
             FROM stations s
             JOIN communes c ON c.idCommune = s.idCommune
             WHERE NOT EXISTS (SELECT 1 FROM velos v WHERE v.idStation = s.idStation
                               AND v.etatVelo = 'disponible' AND v.niveauBatterie >= 20)
             ORDER BY s.nomStation"
        );
    }

    /** Stations dont toutes les bornes sont occupées (retour impossible). @return list<array<string,string|null>> */
    public function fullStations(): array
    {
        return $this->db->all(
            'SELECT s.idStation AS id, s.nomStation AS nom, c.nomCommune AS commune
             FROM stations s
             JOIN communes c ON c.idCommune = s.idCommune
             WHERE (SELECT COUNT(*) FROM velos v WHERE v.idStation = s.idStation) >= s.nbBornes
             ORDER BY s.nomStation'
        );
    }
}
