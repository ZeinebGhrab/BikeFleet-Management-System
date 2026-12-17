-- ===============================================
-- 4. Mise à jour des données dans les tables 
-- ===============================================


-- ==== 4.1. GESTION DES ADHÉRENTS ==== 

-- 4.1.1 Ajouter un nouvel adhérent
INSERT INTO adherents (
    idAdherent, nomAdherent, prenomAdherent, adresseAdherent,
    emailAdherent, telephoneAdherent, dateAdhesion, idCommune
)
VALUES (
    (SELECT COALESCE(MAX(idAdherent), 0) + 1 FROM adherents),
    'Jean', 'Jean', '2 rue du Port',
    'jean.jean@gmail.fr', '06 11 22 33 44',
    CURRENT_DATE, 2
);


-- 4.1.2 Modifier les informations d'un adhérent
UPDATE adherents
SET emailAdherent = 'nouveau.mail@example.com',
    telephoneAdherent = '06 99 88 77 66'
WHERE idAdherent = 1;

-- 4.1.3 Modifier l'adresse d'un adhérent
UPDATE adherents
SET adresseAdherent = '15 rue de Bordeaux'
WHERE idAdherent = 2;


-- 4.1.4 Supprimer un adhérent s'il n'a jamais effectué d'emprunt
DELETE FROM adherents
WHERE emailAdherent = 'jean.jean@gmail.fr'
AND idAdherent NOT IN (
    SELECT idAdherent
    FROM emprunts
);



-- ==== 4.2. GESTION DES STATIONS ====

-- 4.2.1 Ajouter une nouvelle station
INSERT INTO stations (
    idStation, nomStation, adresseStation,
    GPSStation, nbBornes, idCommune
)
VALUES (
    (SELECT COALESCE(MAX(idStation), 0) + 1 FROM stations),
    'Station Pessac Centre',
    '3 place de la Ve République',
    '44.806000, -0.631000',
    8, 3
);

-- 4.2.2 Modifier la capacité d'une station
UPDATE stations
SET nbBornes = 12
WHERE idStation = 3;



-- ==== 4.3. GESTION DES VÉLOS ====

-- 4.3.1 Ajouter un nouveau vélo
INSERT INTO velos (
    referenceVelo, marqueVelo, modeleVelo, etatVelo,
    dateMiseEnService, kilometrageVelo, niveauBatterie, idStation
)
VALUES (
    (SELECT COALESCE(MAX(referenceVelo), 0) + 1 FROM velos),
    'Giant', 'Escape 3', 'disponible',
    CURRENT_DATE, 0, 100, 1
);


-- 4.3.2 Déplacer un vélo vers une autre station
-- Le vélo doit être disponible.
UPDATE velos
SET idStation = 10
WHERE referenceVelo = 2
  AND etatVelo = 'disponible';

-- 4.3.3 Recharger les vélos disponibles d'une station
UPDATE velos
SET niveauBatterie = 100
WHERE idStation = 1
AND etatVelo = 'disponible';

-- 4.3.4 Modifier le niveau de batterie d'un vélo
UPDATE velos
SET niveauBatterie = 80
WHERE referenceVelo = 3;

-- 4.3.5 Mettre un vélo hors service
UPDATE velos
SET etatVelo = 'hors_service',
idStation = NULL
WHERE referenceVelo = 6;


-- ==== 4.4. GESTION DES EMPRUNTS ====


-- 4.4.1 Enregistrer le départ d'un vélo
-- Le trigger vérifie la disponibilité du vélo,
-- sa station, sa batterie et l'existence d'un emprunt actif.
INSERT INTO emprunts (
    idEmprunt, dateHeureDepart, idStationDepart,
    idAdherent, referenceVelo
)
VALUES (
    (SELECT COALESCE(MAX(idEmprunt), 0) + 1 FROM emprunts),
    CURRENT_TIMESTAMP, 10, 1, 2
);


-- 4.4.2 Enregistrer le retour d'un vélo
-- Le trigger remet automatiquement le vélo à la station
-- d'arrivée et actualise son kilométrage.
UPDATE emprunts
SET idStationRetour = 11,
    dateHeureRetour = CURRENT_TIMESTAMP,
    distance = 2.5
WHERE referenceVelo = 2
  AND dateHeureRetour IS NULL;


-- ==== 4.5. GESTION DES INTERVENTIONS ====

-- 4.5.1 Enregistrer une nouvelle intervention de maintenance
-- Le trigger met automatiquement le vélo en maintenance.
INSERT INTO interventions (
    idIntervention, dateIntervention, natureIntervention,
    dureeIntervention, referenceVelo
)
VALUES (
    (SELECT COALESCE(MAX(idIntervention), 0) + 1 FROM interventions),
    CURRENT_DATE,
    'Contrôle du moteur',
    INTERVAL '2 hours',
    5
);

-- 4.5.2 Terminer une intervention de maintenance
-- Le trigger remet automatiquement le vélo en service
-- s'il ne possède plus d'intervention active.
UPDATE interventions
SET terminee = TRUE
WHERE idIntervention = (
SELECT MAX(idIntervention)
FROM interventions
WHERE referenceVelo = 5
);