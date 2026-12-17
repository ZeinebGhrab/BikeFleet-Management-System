<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class CommuneRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return list<array<string,string|null>> */
    public function summary(): array
    {
        return $this->db->all(
            "SELECT c.idCommune AS id, c.nomCommune AS nom,
                    (SELECT COUNT(*) FROM stations s WHERE s.idCommune = c.idCommune) AS stations,
                    (SELECT COALESCE(SUM(s.nbBornes), 0) FROM stations s WHERE s.idCommune = c.idCommune) AS bornes,
                    (SELECT COUNT(*) FROM velos v JOIN stations s ON s.idStation = v.idStation
                      WHERE s.idCommune = c.idCommune AND v.etatVelo = 'disponible') AS dispo,
                    (SELECT COUNT(*) FROM adherents a WHERE a.idCommune = c.idCommune) AS adherents
             FROM communes c
             ORDER BY c.nomCommune"
        );
    }
}
