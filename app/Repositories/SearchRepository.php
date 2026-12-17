<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;

/** Recherche plein texte (ILIKE) sur adhérents, stations et communes. */
final class SearchRepository
{
    public function __construct(private Database $db)
    {
    }

    /** @return list<array<string,string|null>> */
    public function adherents(string $q): array
    {
        return $this->db->all(
            "SELECT a.idAdherent AS id, a.nomAdherent AS nom, a.prenomAdherent AS prenom, a.adresseAdherent AS adresse,
                    a.emailAdherent AS email, a.telephoneAdherent AS telephone, a.dateAdhesion AS adhesion,
                    c.nomCommune AS commune,
                    COUNT(e.idEmprunt) AS nb_emprunts,
                    MAX(CASE WHEN e.dateHeureRetour IS NULL THEN e.referenceVelo END) AS velo_en_cours,
                    MAX(CASE WHEN e.dateHeureRetour IS NULL THEN s.nomStation END) AS depart_en_cours
             FROM adherents a
             JOIN communes c ON c.idCommune = a.idCommune
             LEFT JOIN emprunts e ON e.idAdherent = a.idAdherent
             LEFT JOIN stations s ON s.idStation = e.idStationDepart
             WHERE a.nomAdherent ILIKE $1
                OR a.prenomAdherent ILIKE $1
                OR (a.prenomAdherent || ' ' || a.nomAdherent) ILIKE $1
                OR (a.nomAdherent || ' ' || a.prenomAdherent) ILIKE $1
                OR a.emailAdherent ILIKE $1
                OR COALESCE(a.telephoneAdherent, '') ILIKE $1
                OR CAST(a.idAdherent AS TEXT) = $2
             GROUP BY a.idAdherent, c.nomCommune
             ORDER BY a.nomAdherent, a.prenomAdherent",
            ['%' . $q . '%', $q]
        );
    }

    /** @return list<array<string,string|null>> */
    public function stations(string $q): array
    {
        return $this->db->all(
            "SELECT s.idStation AS id, s.nomStation AS nom, s.adresseStation AS adresse, s.GPSStation AS gps,
                    s.nbBornes AS bornes, c.idCommune AS commune_id, c.nomCommune AS commune,
                    COUNT(v.referenceVelo) AS present,
                    COUNT(v.referenceVelo) FILTER (WHERE v.etatVelo = 'disponible') AS dispo,
                    COUNT(v.referenceVelo) FILTER (WHERE v.etatVelo = 'en_maintenance') AS maint,
                    COUNT(v.referenceVelo) FILTER (WHERE v.etatVelo = 'hors_service') AS hs
             FROM stations s
             JOIN communes c ON c.idCommune = s.idCommune
             LEFT JOIN velos v ON v.idStation = s.idStation
             WHERE s.nomStation ILIKE $1 OR s.adresseStation ILIKE $1 OR c.nomCommune ILIKE $1
                OR CAST(s.idStation AS TEXT) = $2
             GROUP BY s.idStation, c.idCommune, c.nomCommune
             ORDER BY s.nomStation",
            ['%' . $q . '%', $q]
        );
    }

    /** @return list<array<string,string|null>> */
    public function communes(string $q): array
    {
        return $this->db->all(
            "SELECT c.idCommune AS id, c.nomCommune AS nom,
                    (SELECT COUNT(*) FROM stations s WHERE s.idCommune = c.idCommune) AS stations,
                    (SELECT COALESCE(SUM(s.nbBornes), 0) FROM stations s WHERE s.idCommune = c.idCommune) AS bornes,
                    (SELECT COUNT(*) FROM velos v JOIN stations s ON s.idStation = v.idStation
                      WHERE s.idCommune = c.idCommune AND v.etatVelo = 'disponible') AS dispo,
                    (SELECT COUNT(*) FROM adherents a WHERE a.idCommune = c.idCommune) AS adherents
             FROM communes c
             WHERE c.nomCommune ILIKE $1 OR CAST(c.idCommune AS TEXT) = $2
             ORDER BY c.nomCommune",
            ['%' . $q . '%', $q]
        );
    }
}
