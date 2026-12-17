<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class StationRepository
{
    public function __construct(private Database $db)
    {
    }

    /**
     * Stations avec occupation et état du parc présent ; lat/lng extraits de GPSStation ("44.83, -0.57").
     * @return list<array<string,mixed>>
     */
    public function withOccupancy(): array
    {
        $rows = $this->db->all(
            "SELECT s.idStation AS id, s.nomStation AS nom, s.adresseStation AS adresse, s.GPSStation AS gps,
                    s.nbBornes AS bornes, c.idCommune AS commune_id, c.nomCommune AS commune,
                    COUNT(v.referenceVelo) FILTER (WHERE v.etatVelo = 'disponible') AS dispo,
                    COUNT(v.referenceVelo) FILTER (WHERE v.etatVelo = 'en_maintenance') AS maint,
                    COUNT(v.referenceVelo) FILTER (WHERE v.etatVelo = 'hors_service') AS hs,
                    COUNT(v.referenceVelo) AS present
             FROM stations s
             JOIN communes c ON c.idCommune = s.idCommune
             LEFT JOIN velos v ON v.idStation = s.idStation
             GROUP BY s.idStation, s.nomStation, s.adresseStation, s.GPSStation, s.nbBornes, c.idCommune, c.nomCommune
             ORDER BY s.nomStation"
        );

        return array_map(static function (array $r): array {
            $parts = array_map('trim', explode(',', (string) $r['gps']));
            $geo = count($parts) === 2 && is_numeric($parts[0]) && is_numeric($parts[1]);
            $bornes = (int) $r['bornes'];
            $present = (int) $r['present'];
            return [
                'id'         => (int) $r['id'],
                'nom'        => $r['nom'],
                'adresse'    => $r['adresse'],
                'commune_id' => (int) $r['commune_id'],
                'commune'    => $r['commune'],
                'lat'        => $geo ? (float) $parts[0] : null,
                'lng'        => $geo ? (float) $parts[1] : null,
                'bornes'     => $bornes,
                'present'    => $present,
                'libres'     => max(0, $bornes - $present),
                'dispo'      => (int) $r['dispo'],
                'maint'      => (int) $r['maint'],
                'hs'         => (int) $r['hs'],
                'taux'       => $bornes > 0 ? (int) round($present / $bornes * 100) : 0,
            ];
        }, $rows);
    }
}
