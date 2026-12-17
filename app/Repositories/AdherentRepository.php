<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class AdherentRepository
{
    public function __construct(private Database $db)
    {
    }

    /** Supprime un adhérent uniquement s'il n'a jamais emprunté. */
    public function deleteIfNoLoans(int $id): void
    {
        $n = $this->db->execute(
            'DELETE FROM adherents a WHERE a.idAdherent = $1
             AND NOT EXISTS (SELECT 1 FROM emprunts e WHERE e.idAdherent = a.idAdherent)',
            [$id]
        );
        if ($n === 0) {
            throw new \DomainException("Suppression impossible : l'adhérent n'existe pas ou possède un historique d'emprunts.");
        }
    }
}
