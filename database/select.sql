-- ===============================================
-- 3. Sélection des données dans les tables 
-- ===============================================

/* Consultation */


-- Variables psql : surchargeables via `psql -v commune_id=3 -f select.sql`
-- Sinon, des valeurs par défaut sont utilisées.

\if :{?debut_semaine}
\else
  \set debut_semaine '2026-11-30'
\endif


\if :{?mois}
\else
  \set mois '2026-12-01'
\endif


\if :{?commune_id}
\else
  \set commune_id 1
\endif


\if :{?station_id}
\else
  \set station_id 1
\endif


\if :{?adherent_id}
\else
  \set adherent_id 1
\endif


-- Liste des stations situées dans une commune donnée, avec leur capacité, le nombre de vélos présents et le nombre de places disponibles
SELECT s.idStation, s.nbBornes, COUNT(v.referenceVelo) AS nbVelos, (s.nbBornes - COUNT(v.referenceVelo)) AS nbPlacesDisponible FROM stations s
LEFT JOIN velos v ON v.idStation = s.idStation
WHERE s.idCommune = :commune_id
GROUP BY s.idStation, s.nbBornes;

-- Liste des vélos disponibles dans une station donnée, classés par niveau de charge décroissant
SELECT referenceVelo, niveauBatterie FROM velos v
WHERE idStation = :station_id AND etatVelo = 'disponible'
ORDER BY niveauBatterie DESC;

-- Liste des stations disposant d’au moins deux vélos disponibles dont le niveau de batterie est supérieur à 50
SELECT idStation FROM velos
WHERE niveauBatterie > 50 AND etatVelo = 'disponible'
GROUP BY idStation
HAVING COUNT(*) >= 2;

-- Liste des vélos actuellement en cours d’utilisation, avec leur station de départ et l’heure de début de l’emprunt
SELECT v.referenceVelo, e.idStationDepart, e.dateHeureDepart
FROM emprunts e
JOIN velos v ON e.referenceVelo = v.referenceVelo
WHERE v.etatVelo = 'en_utilisation'
  AND e.dateHeureRetour IS NULL;

-- Historique des emprunts d’un adhérent, avec les stations de départ et d’arrivée, les dates et les distances parcourues.
SELECT idStationDepart, idStationRetour, dateHeureDepart, dateHeureRetour, distance FROM emprunts
WHERE idAdherent = :adherent_id;

-- Liste des adhérents ayant emprunté au moins deux vélos différents au cours d’une même journée.
SELECT
    idAdherent,
    DATE(dateHeureDepart) AS jour,
    COUNT(DISTINCT referenceVelo) AS nb_velos
FROM emprunts
GROUP BY idAdherent, DATE(dateHeureDepart)
HAVING COUNT(DISTINCT referenceVelo) >= 2;

-- Liste des vélos n’ayant jamais été empruntés
SELECT referenceVelo FROM velos
EXCEPT 
SELECT DISTINCT referenceVelo FROM emprunts; 

-- Liste des vélos actuellement en maintenance, avec les informations relatives à leur dernière intervention
SELECT
       v.referenceVelo,
       v.marqueVelo,
       v.modeleVelo,
       i.dateIntervention,
       i.natureIntervention,
       i.dureeIntervention,
       i.terminee
FROM interventions i
JOIN velos v ON i.referenceVelo = v.referenceVelo
WHERE v.etatVelo = 'en_maintenance'
  AND i.dateIntervention = (
      SELECT MAX(i2.dateIntervention)
      FROM interventions i2
      WHERE i2.referenceVelo = i.referenceVelo
  )
ORDER BY v.referenceVelo;


-------------------------------------------------------------------------------------------------------------------

/* Statistiques */


-- Utilisation des vélos : pour chaque vélo, le nombre total d’emprunts et le nombre d’adhérents distincts l’ayant utilisé au cours des trente derniers jours.
SELECT v.referenceVelo,
      COUNT(e.idEmprunt) AS nb_emprunts_30j,
      COUNT(DISTINCT e.idAdherent ) AS nb_adherents_distincts 

FROM velos v LEFT JOIN  emprunts e ON e.referenceVelo = v.referenceVelo 
AND  e.dateHeureDepart >= CURRENT_DATE - INTERVAL '30 days'
GROUP BY v.referenceVelo
ORDER BY nb_emprunts_30j DESC;


-- Distances parcourues : pour chaque vélo, la distance totale et la distance moyenne parcourues au cours d’une semaine donnée
SELECT e.referenceVelo,
      SUM(e.distance) AS distance_totale_km,
      AVG(e.distance) AS distance_moyenne_km
FROM emprunts e
WHERE e.dateHeureDepart >= :'debut_semaine'::date
  AND e.dateHeureDepart <  :'debut_semaine'::date + INTERVAL '1 week'
  AND e.dateHeureRetour IS NOT NULL
GROUP BY e.referenceVelo
ORDER BY e.referenceVelo;


-- Vélos fortement utilisés : la liste des vélos ayant effectué au moins dix trajets au cours des trente derniers jours, classés par nombre décroissant de trajets
SELECT
    v.referenceVelo,
    v.marqueVelo,
    v.modeleVelo,
    COUNT(e.idEmprunt) AS nb_trajets

FROM velos v
JOIN emprunts e
    ON v.referenceVelo = e.referenceVelo

WHERE e.dateHeureDepart >= CURRENT_DATE - INTERVAL '30 days'
  AND e.dateHeureRetour IS NOT NULL

GROUP BY
    v.referenceVelo,
    v.marqueVelo,
    v.modeleVelo

HAVING COUNT(e.idEmprunt) >= 10

ORDER BY nb_trajets DESC;


--  Fréquentation des stations : pour chaque station, le nombre de départs et d’arrivées au cours d’un mois donné

SELECT s.idStation, s.nomStation,
       (SELECT  COUNT(*) FROM emprunts e 
         WHERE e.idStationDepart = s.idStation
           AND e.DateHeureDepart >= :'mois'::date
           AND e.DateHeureDepart <  :'mois'::date + INTERVAL '1 month') AS nb_departs,
       (SELECT COUNT(*) FROM emprunts e  
         WHERE  e.idStationRetour = s.idStation
           AND e.DateHeureRetour >= :'mois'::date
           AND e.DateHeureRetour <  :'mois'::date + INTERVAL '1 month') AS nb_arrivees
FROM stations s
ORDER BY s.idStation, s.nomStation;



-- Statistiques de maintenance : pour chaque vélo ayant fait l’objet d’au moins une intervention au cours de l’année écoulée, le nombre d’interventions et la durée totale des interventions.

SELECT
    v.referenceVelo,
    v.marqueVelo,
    v.modeleVelo,
    COUNT(i.idIntervention) AS nb_interventions,
    SUM(i.dureeIntervention) AS duree_totale_interventions

FROM velos v
JOIN interventions i
    ON v.referenceVelo = i.referenceVelo

WHERE i.dateIntervention >= CURRENT_DATE - INTERVAL '1 year'

GROUP BY
    v.referenceVelo,
    v.marqueVelo,
    v.modeleVelo

ORDER BY nb_interventions DESC;


-- Classement des stations : pour chaque commune, les trois stations ayant enregistré le plus grand nombre de départs au cours des trente derniers jours, avec leur nombre de départs respectif

 WITH departs AS (
    SELECT s.idCommune, s.nomStation, count(*) AS nb_departs
    FROM emprunts e
    JOIN stations s ON s.idStation = e.idStationDepart
    WHERE e.dateHeureDepart >= CURRENT_DATE - INTERVAL '30 days'
    GROUP BY s.idCommune, s.idStation, s.nomStation
),
classement AS (
    SELECT d.*,
           RANK() OVER (PARTITION BY d.idCommune ORDER BY d.nb_departs DESC) AS rang
    FROM departs d
)
select c.nomCommune, cl.rang, cl.nomStation, cl.nb_departs
FROM classement cl
JOIN communes c ON c.idCommune = cl.idCommune
WHERE cl.rang <= 3
ORDER BY c.nomCommune, cl.rang, cl.nomStation;



