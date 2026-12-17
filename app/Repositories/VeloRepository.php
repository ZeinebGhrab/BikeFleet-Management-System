<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class VeloRepository
{
    public function __construct(private Database $db)
    {
    }

    /**
     * Liste filtrée de la flotte.
     * @param array{etat?:string,station?:string,q?:string} $filters
     * @return list<array<string,string|null>>
     */
    public function search(array $filters): array
    {
        $where = [];
        $params = [];
        if (($filters['etat'] ?? '') !== '') {
            $params[] = $filters['etat'];
            $where[] = 'v.etatVelo = $' . count($params);
        }
        if (($filters['station'] ?? '') !== '') {
            $params[] = (int) $filters['station'];
            $where[] = 'v.idStation = $' . count($params);
        }
        if (($filters['q'] ?? '') !== '') {
            $params[] = '%' . $filters['q'] . '%';
            $like = '$' . count($params);
            $params[] = $filters['q'];
            $exact = '$' . count($params);
            $where[] = "(v.marqueVelo ILIKE {$like} OR v.modeleVelo ILIKE {$like} OR CAST(v.referenceVelo AS TEXT) = {$exact})";
        }

        return $this->db->all(
            'SELECT v.referenceVelo AS reference, v.marqueVelo AS marque, v.modeleVelo AS modele, v.etatVelo AS etat,
                    v.niveauBatterie AS batterie, v.kilometrageVelo AS km, v.dateMiseEnService AS mise_en_service,
                    v.idStation AS station_id, s.nomStation AS station,
                    (SELECT COUNT(*) FROM emprunts e WHERE e.referenceVelo = v.referenceVelo) AS nb_emprunts
             FROM velos v
             LEFT JOIN stations s ON s.idStation = v.idStation'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
            . ' ORDER BY v.referenceVelo',
            $params
        );
    }

    /** @return array<string,int> état => nombre de vélos */
    public function countByState(): array
    {
        $out = [];
        foreach ($this->db->all('SELECT etatVelo AS etat, COUNT(*) AS n FROM velos GROUP BY etatVelo') as $r) {
            $out[(string) $r['etat']] = (int) $r['n'];
        }
        return $out;
    }

    /** Ajoute un vélo neuf, disponible, dans une station. */
    public function addToStation(string $marque, string $modele, int $battery, int $stationId): int
    {
        return $this->db->transaction(function () use ($marque, $modele, $battery, $stationId): int {
            $id = $this->db->nextId('velos', 'referenceVelo');
            $this->db->execute(
                "INSERT INTO velos (referenceVelo, marqueVelo, modeleVelo, etatVelo, dateMiseEnService, kilometrageVelo, niveauBatterie, idStation)
                 VALUES ($1, $2, $3, 'disponible', CURRENT_DATE, 0, $4, $5)",
                [$id, $marque, $modele, $battery, $stationId]
            );
            return $id;
        });
    }

    /** Recharge à 100 % tous les vélos disponibles d'une station. */
    public function rechargeStation(int $stationId): int
    {
        return $this->db->execute(
            "UPDATE velos SET niveauBatterie = 100 WHERE idStation = $1 AND etatVelo = 'disponible'",
            [$stationId]
        );
    }

    public function move(int $velo, int $stationId): void
    {
        $n = $this->db->execute(
            "UPDATE velos SET idStation = $1 WHERE referenceVelo = $2 AND etatVelo = 'disponible'",
            [$stationId, $velo]
        );
        if ($n === 0) {
            throw new \DomainException('Seul un vélo disponible peut être déplacé vers une autre station.');
        }
    }
}
