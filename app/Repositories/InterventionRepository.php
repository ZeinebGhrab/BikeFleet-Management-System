<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class InterventionRepository
{
    public function __construct(private Database $db)
    {
    }

    /** Déclare une intervention : le trigger passe le vélo en maintenance. */
    public function start(int $velo, string $nature, ?string $duree): int
    {
        return $this->db->transaction(function () use ($velo, $nature, $duree): int {
            $id = $this->db->nextId('interventions', 'idIntervention');
            $this->db->execute(
                'INSERT INTO interventions (idIntervention, dateIntervention, natureIntervention, dureeIntervention, terminee, referenceVelo)
                 VALUES ($1, CURRENT_DATE, $2, $3::interval, FALSE, $4)',
                [$id, $nature, $duree, $velo]
            );
            return $id;
        });
    }

    /** Clôture : le trigger remet le vélo en service s'il n'a plus d'autre intervention ouverte. */
    public function finish(int $id): void
    {
        $n = $this->db->execute('UPDATE interventions SET terminee = TRUE WHERE idIntervention = $1 AND terminee = FALSE', [$id]);
        if ($n === 0) {
            throw new \DomainException("Cette intervention n'existe pas ou est déjà clôturée.");
        }
    }
}
