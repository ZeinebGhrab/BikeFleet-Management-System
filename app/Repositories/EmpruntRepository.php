<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

final class EmpruntRepository
{
    public function __construct(private Database $db)
    {
    }

    /** Emprunts en cours, avec la durée écoulée en minutes. @return list<array<string,string|null>> */
    public function active(): array
    {
        return $this->db->all(
            "SELECT e.idEmprunt AS id, e.referenceVelo AS velo, v.marqueVelo || ' ' || v.modeleVelo AS modele,
                    a.prenomAdherent || ' ' || a.nomAdherent AS adherent, s.nomStation AS depart,
                    e.dateHeureDepart AS depart_le,
                    FLOOR(EXTRACT(EPOCH FROM (CURRENT_TIMESTAMP - e.dateHeureDepart)) / 60)::int AS minutes
             FROM emprunts e
             JOIN velos v ON v.referenceVelo = e.referenceVelo
             JOIN adherents a ON a.idAdherent = e.idAdherent
             JOIN stations s ON s.idStation = e.idStationDepart
             WHERE e.dateHeureRetour IS NULL
             ORDER BY e.dateHeureDepart DESC"
        );
    }

    /** Départ d'un vélo : la station de départ est celle où se trouve le vélo. */
    public function start(int $adherent, int $velo): int
    {
        return $this->db->transaction(function () use ($adherent, $velo): int {
            $station = $this->db->value('SELECT idStation FROM velos WHERE referenceVelo = $1 FOR UPDATE', [$velo]);
            if ($station === null) {
                throw new \DomainException("Ce vélo n'est rattaché à aucune station : départ impossible.");
            }
            $id = $this->db->nextId('emprunts', 'idEmprunt');
            $this->db->execute(
                'INSERT INTO emprunts (idEmprunt, dateHeureDepart, idStationDepart, idAdherent, referenceVelo)
                 VALUES ($1, CURRENT_TIMESTAMP, $2, $3, $4)',
                [$id, (int) $station, $adherent, $velo]
            );
            return $id;
        });
    }

    public function finish(int $emprunt, int $stationRetour, float $distance): void
    {
        $n = $this->db->execute(
            'UPDATE emprunts SET idStationRetour = $1, dateHeureRetour = CURRENT_TIMESTAMP, distance = $2
             WHERE idEmprunt = $3 AND dateHeureRetour IS NULL',
            [$stationRetour, $distance, $emprunt]
        );
        if ($n === 0) {
            throw new \DomainException("Cet emprunt n'existe pas ou est déjà terminé.");
        }
    }

    /** Distances connues entre stations, clé "min-max" (la table impose idStation1 < idStation2). @return array<string,float> */
    public function distanceMap(): array
    {
        $map = [];
        foreach ($this->db->all('SELECT idStation1 AS a, idStation2 AS b, distanceKM AS km FROM distances') as $r) {
            $map[$r['a'] . '-' . $r['b']] = (float) $r['km'];
        }
        return $map;
    }

    /** Date du dernier départ enregistré (sert à proposer des périodes qui contiennent des données). */
    public function latestDeparture(): ?string
    {
        return $this->db->value('SELECT MAX(dateHeureDepart)::date FROM emprunts');
    }
}
