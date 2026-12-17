-- Les triggers de départ sont temporairement désactivés pour importer
-- des emprunts déjà terminés et des interventions historiques terminées.
-- Les contraintes CHECK, clés étrangères et index uniques restent actifs.
ALTER TABLE emprunts DISABLE TRIGGER trg_emprunt_depart;
ALTER TABLE interventions DISABLE TRIGGER trg_intervention_debut;


-- ===============================================
-- 2. Insertion des données dans les tables 
-- ===============================================

--- Ajout de données pour la table communes ---

INSERT INTO communes(idCommune, nomCommune) VALUES 
(1, 'Bordeaux'),
(2, 'Talence'),
(3, 'Pessac'),
(4, 'Mérignac'),
(5, 'Bègles'),
(6, 'Cenon'),
(7, 'Lormont'),
(8, 'Floirac'),
(9, 'Eysines'),
(10, 'Le Bouscat'),
(11, 'Gradignan'),
(12, 'Villenave-d''Ornon'),
(13, 'Saint-Médard-en-Jalles'),
(14, 'Bruges'),
(15, 'Le Haillan'),
(16, 'Cestas'),
(17, 'Pessac-sur-Dordogne'),
(18, 'Mérignac-sur-Gironde'),
(19, 'Bègles-sur-Gironde'),
(20, 'Cenon-sur-Gironde');

--- Ajout de données pour la table adherants ---

INSERT INTO adherents(idAdherent, nomAdherent, prenomAdherent, adresseAdherent, emailAdherent, telephoneAdherent, dateAdhesion, idCommune) VALUES 
(1, 'Dupont', 'Jean', '12 rue de la Paix', 'jean.dupont@gmail.com', '06 12 34 56 78', '2020-01-15', 1),
(2, 'Martin', 'Marie', '34 avenue des Champs', 'marie.martin@yahoo.com', '06 23 45 67 89', '2020-02-20', 2),
(3, 'Durand', 'Pierre', '56 boulevard Saint-Germain', 'pierre.durand@bordeaux-inp.fr', '06 34 56 78 90', '2020-03-10', 3),
(4, 'Lefevre', 'Sophie', '78 rue de la République', 'sophie.lefevre@enseirb-matmeca.fr', '06 45 67 89 01', '2020-04-05', 4),
(5, 'Moreau', 'Luc', '90 avenue de la Liberté', 'luc.moreau@orange.fr', '06 56 78 90 12', '2020-05-15', 5),
(6, 'Petit', 'Claire', '12 rue des Lilas', 'claire.petit@icloud.com', '06 67 89 01 23', '2020-06-20', 6),
(7, 'Rousseau', 'Julien', '34 avenue des Fleurs', 'julien.rousseau@outlook.com', '06 78 90 12 34', '2020-07-10', 7),
(8, 'Fournier', 'Camille', '56 boulevard des Arts', 'camille.fournier@gmail.com', '06 89 01 23 45', '2020-08-15', 8),
(9, 'Blanc', 'Émilie', '78 rue de la Liberté', 'emilie.blanc@laposte.net', '06 90 12 34 56', '2020-09-20', 9);

--- Ajout de données pour la table stations ---

INSERT INTO stations(idStation, nomStation, idCommune, adresseStation, GPSStation, nbBornes) VALUES 
(1, 'Hôtel de Ville', 1, 'Place Pey-Berland', '44.837500, -0.579200', 10),
(2, 'Peixotto', 2, 'Cours de la Libération', '44.798500, -0.588000', 8),
(3, 'Bougnard', 3, 'Avenue Bougnard', '44.795200, -0.638400', 12),
(4, 'Mérignac Centre', 4, 'Place Charles de Gaulle', '44.843100, -0.647900', 6),
(5, 'Terres Neuves', 5, 'Allée des Pruniers', '44.814500, -0.552500', 9),
(6, 'Cenon Gare', 6, 'Avenue Jean Jaurès', '44.851200, -0.533200', 7),
(7, 'Lauriers', 7, 'Rue des Lauriers', '44.869400, -0.525100', 5),
(8, 'Dravemont', 8, 'Avenue Salvador Allende', '44.839800, -0.519500', 11),
(9, 'Eysines Centre', 9, 'Avenue du Médoc', '44.889100, -0.635300', 4),
(10, 'Gare Saint-Jean', 1, 'Rue Charles Domercq', '44.825800, -0.556200', 8),
(11, 'Quai des Chartrons', 1, 'Quai des Chartrons', '44.852100, -0.570300', 7),
(12, 'Forum', 2, 'Place Alcalá de Henares', '44.806500, -0.595200', 8),
(13, 'Arts et Métiers', 2, 'Esplanade des Arts et Métiers', '44.805600, -0.605200', 10);


INSERT INTO distances(idStation1, idStation2, distanceKM) VALUES 
(1, 2, 3.5),
(1, 3, 4.2),
(1, 4, 5.0),
(2, 3, 2.8),
(2, 4, 3.6),
(3, 4, 1.5),
(3, 5, 2.0),
(4, 5, 2.5),
(5, 6, 3.0),
(6, 7, 4.0),
(7, 8, 5.5),
(8, 9, 6.0),
(1, 10, 2.5),
(1, 11, 3.0),
(10, 11, 2.2),
(2, 12, 1.8),
(2, 13, 2.3),
(12, 13, 1.2);
--- Création de la table vélos ---

INSERT INTO velos(referenceVelo, marqueVelo, modeleVelo, etatVelo, dateMiseEnService, kilometrageVelo, niveauBatterie, idStation) VALUES 
(1, 'Giant', 'Escape 3', 'disponible', '2020-01-01', 1200, 80, 2),
(2, 'Trek', 'FX 2', 'disponible', '2020-02-15', 800, 90, 3),
(3, 'Specialized', 'Sirrus X', 'disponible', '2020-03-10', 1500, 60, 2),
(4, 'Cannondale', 'Quick 4', 'en_utilisation', '2020-04-05', 500, 100, NULL),
(5, 'Scott', 'Sub Cross 30', 'disponible', '2020-05-20', 700, 85, 7),
(6, 'Bianchi', 'C-Sport 1', 'disponible', '2020-06-15', 900, 75, 8),
(7, 'Merida', 'Crossway Urban TFS 100-D', 'disponible', '2020-07-10', 1100, 50, 4),
(8, 'Cube', 'Touring Hybrid Pro 500 Allroad Trapeze (2021)', 'disponible', '2020-08-05', 600, 95, 9),
(9, 'KTM', 'Macina Cross P5 (2021)', 'hors_service', '2020-09-20', 400, 100, 5),
(10, 'Raleigh', 'Motus Tour', 'en_utilisation', '2020-10-15', 300, 90, NULL),
(11, 'Cannondale', 'Quick 4', 'disponible', '2020-11-01', 500, 100, 1),
(12, 'Trek', 'FX 2', 'disponible', '2020-12-15', 800, 90, 2),
(13, 'Specialized', 'Sirrus X', 'disponible', '2021-01-10', 1500, 60, 3),
(14, 'Giant', 'Escape 3', 'en_utilisation', '2021-02-05', 1200, 80, NULL),
(15, 'Scott', 'Sub Cross 30', 'disponible', '2021-03-20', 700, 85, 5);

--- Ajout de données pour la table emprunts ---

INSERT INTO emprunts(idEmprunt, dateHeureDepart, dateHeureRetour, distance, idStationDepart, idStationRetour, referenceVelo, idAdherent) VALUES 
(1, '2023-01-15 10:00:00', '2023-01-15 10:30:00', 5.0, 1, 2, 1, 3),
(2, '2023-01-16 14:00:00', '2023-01-16 14:45:00', 7.5, 2, 3, 2, 2),
(3, '2023-01-17 09:30:00', '2023-01-17 10:15:00', 4.0, 3, 4, 2, 2),
(4, '2023-01-18 11:15:00', '2023-01-18 11:50:00', 6.0, 4, 5, 4, 1),
(5, '2023-01-19 13:45:00', '2023-01-19 14:20:00', 8.0, 5, 6, 5, 5),
(6, '2023-01-20 15:30:00', '2023-01-20 16:10:00', 3.5, 6, 7, 6, 4),
(7, '2023-01-21 17:00:00', '2023-01-21 17:40:00', 5.5, 7, 8, 7, 3),
(8, '2023-01-22 09:15:00', '2023-01-22 09:50:00', 4.5, 8, 9, 8, 2),
(9, '2023-01-23 11:30:00', '2023-01-23 12:05:00', 6.5, 9, 1, 9, 1),
(10, '2023-01-24 14:45:00', '2023-01-24 15:20:00', 7.0, 1, 2, 10, 5),
(11, CURRENT_TIMESTAMP - INTERVAL '25 minutes', NULL, NULL, 2, NULL, 4, 4),
(12, CURRENT_TIMESTAMP - INTERVAL '10 minutes', NULL, NULL, 5, NULL, 10, 6),
(13, CURRENT_TIMESTAMP - INTERVAL '40 minutes', NULL, NULL, 4, NULL, 14, 7),
(14, '2026-10-20 08:00:00', '2026-10-20 08:35:00', 4.5, 1, 2, 1, 1), /*Emprunts récents : octobre et novembre 2026*/
(15, '2026-10-20 09:15:00', '2026-10-20 09:55:00', 6.2, 2, 3, 2, 2),
(16, '2026-10-20 14:00:00', '2026-10-20 14:30:00', 3.1, 3, 1, 5, 3),
(17, '2026-10-22 08:30:00', '2026-10-22 09:10:00', 5.8, 1, 3, 1, 4),
(18, '2026-10-22 11:00:00', '2026-10-22 11:45:00', 7.4, 4, 5, 2, 5),
(19, '2026-10-22 16:00:00', '2026-10-22 16:25:00', 2.8, 5, 6, 5, 6),
(20, '2026-10-24 09:00:00', '2026-10-24 09:50:00', 8.5, 2, 4, 1, 7),
(21, '2026-10-24 10:30:00', '2026-10-24 11:05:00', 4.0, 3, 5, 2, 8),
(22, '2026-10-24 15:00:00', '2026-10-24 15:40:00', 6.7, 6, 7, 5, 9),
(23, '2026-10-26 08:15:00', '2026-10-26 08:50:00', 4.2, 1, 2, 1, 2),
(24, '2026-10-26 12:00:00', '2026-10-26 12:45:00', 7.8, 2, 3, 2, 3),
(25, '2026-10-26 17:00:00', '2026-10-26 17:30:00', 3.5, 4, 6, 5, 4),
(26, '2026-10-29 09:00:00', '2026-10-29 09:40:00', 5.5, 1, 3, 1, 5),
(27, '2026-10-29 10:00:00', '2026-10-29 10:35:00', 4.8, 2, 4, 2, 6),
(28, '2026-10-29 14:30:00', '2026-10-29 15:15:00', 7.2, 5, 7, 5, 7),
(29, '2026-11-01 09:30:00', '2026-11-01 10:10:00', 5.0, 1, 2, 1, 8),
(30, '2026-11-01 11:00:00', '2026-11-01 11:45:00', 6.5, 3, 4, 2, 9),
(31, '2026-11-01 15:00:00', '2026-11-01 15:35:00', 4.3, 5, 6, 5, 1),
(32, '2026-11-04 08:00:00', '2026-11-04 08:40:00', 5.7, 1, 3, 1, 2),
(33, '2026-11-04 10:30:00', '2026-11-04 11:15:00', 7.0, 2, 5, 2, 3),
(34, '2026-11-04 16:00:00', '2026-11-04 16:30:00', 3.2, 4, 6, 5, 4),
(35, '2026-11-07 09:00:00', '2026-11-07 09:45:00', 6.8, 1, 2, 1, 5),
(36, '2026-11-07 11:00:00', '2026-11-07 11:35:00', 4.1, 2, 3, 2, 6),
(37, '2026-11-07 14:00:00', '2026-11-07 14:50:00', 8.0, 5, 7, 5, 7),
(38, '2026-11-10 08:30:00', '2026-11-10 09:10:00', 5.2, 1, 3, 1, 8),
(39, '2026-11-10 12:00:00', '2026-11-10 12:40:00', 6.0, 2, 4, 2, 9),
(40, '2026-11-10 17:00:00', '2026-11-10 17:30:00', 3.7, 4, 5, 5, 1),
(41, '2026-11-13 09:00:00', '2026-11-13 09:45:00', 6.4, 1, 2, 1, 3),
(42, '2026-11-13 10:30:00', '2026-11-13 11:05:00', 4.6, 2, 3, 2, 4),
(43, '2026-11-13 15:00:00', '2026-11-13 15:40:00', 7.1, 5, 6, 5, 5),
(44, '2026-11-16 08:00:00', '2026-11-16 08:35:00', 4.9, 1, 3, 1, 6),
(45, '2026-11-16 11:00:00', '2026-11-16 11:50:00', 8.2, 2, 4, 2, 7),
(46, '2026-11-16 16:00:00', '2026-11-16 16:30:00', 3.4, 4, 6, 5, 8),
(47, '2026-11-18 08:15:00', '2026-11-18 08:55:00', 5.6, 1, 2, 1, 9),
(48, '2026-11-18 10:00:00', '2026-11-18 10:45:00', 7.3, 2, 3, 2, 1),
(49, '2026-11-18 13:00:00', '2026-11-18 13:35:00', 4.4, 5, 7, 5, 2),
(50, '2026-10-25 08:00:00', '2026-10-25 08:40:00', 5.1, 3, 4, 6, 3),
(51, '2026-11-02 09:00:00', '2026-11-02 09:35:00', 4.0, 6, 8, 6, 4),
(52, '2026-11-09 14:00:00', '2026-11-09 14:50:00', 8.3, 7, 9, 8, 5),
(53, '2026-11-15 11:00:00', '2026-11-15 11:45:00', 6.9, 8, 9, 8, 6),
(54, '2026-10-21 08:00:00', '2026-10-21 08:35:00', 4.5, 10, 1, 1, 1),
(55, '2026-10-23 09:00:00', '2026-10-23 09:40:00', 5.8, 12, 2, 2, 2),
(56, '2026-10-27 14:00:00', '2026-10-27 14:40:00', 6.2, 11, 1, 5, 3),
(57, '2026-10-30 10:00:00', '2026-10-30 10:35:00', 4.1, 13, 2, 6, 4),
(58, '2026-11-03 08:30:00', '2026-11-03 09:10:00', 5.4, 10, 11, 1, 5),
(59, '2026-11-06 11:00:00', '2026-11-06 11:45:00', 7.0, 12, 13, 2, 6),
(60, '2026-11-12 15:00:00', '2026-11-12 15:40:00', 6.5, 11, 10, 5, 7),
(61, '2026-11-17 09:00:00', '2026-11-17 09:40:00', 5.2, 13, 12, 6, 8);

--- Ajout de données pour la table interventions ---

INSERT INTO interventions
(idIntervention, dateIntervention, natureIntervention, dureeIntervention, referenceVelo, terminee) VALUES
(1, '2024-02-01', 'Révision générale', INTERVAL '1 hour', 3, TRUE),
(2, '2023-02-05', 'Changement de pneu', INTERVAL '30 minutes', 7, TRUE),
(3, '2023-02-10', 'Remplacement de batterie', INTERVAL '45 minutes', 9, TRUE),
(4, '2023-02-15', 'Réglage des freins', INTERVAL '20 minutes', 1, TRUE),
(5, '2024-02-20', 'Graissage de la chaîne', INTERVAL '15 minutes', 5, TRUE),
(6, CURRENT_DATE - 20, 'Panne du moteur', INTERVAL '3 hours', 13, TRUE),
(7, CURRENT_DATE - 60, 'Réglage des freins', INTERVAL '30 minutes', 13, TRUE),
(8, CURRENT_DATE - 90, 'Changement de pneu', INTERVAL '40 minutes', 1, TRUE),
(9, CURRENT_DATE - 5, 'Révision des freins', INTERVAL '45 minutes', 2, TRUE),
(10, CURRENT_DATE - 12, 'Contrôle de la batterie', INTERVAL '1 hour', 4, TRUE),
(11, CURRENT_DATE - 25, 'Remplacement de pneu', INTERVAL '35 minutes', 6, TRUE),
(12, CURRENT_DATE - 40, 'Réparation de la chaîne', INTERVAL '50 minutes', 8, TRUE),
(13, CURRENT_DATE - 75, 'Révision générale', INTERVAL '2 hours', 10, TRUE),
(14, CURRENT_DATE - 100, 'Remplacement de batterie', INTERVAL '1 hour', 11, TRUE),
(15, CURRENT_DATE - 150, 'Réglage des freins', INTERVAL '25 minutes', 12, TRUE),
(16, CURRENT_DATE - 200, 'Réparation du moteur', INTERVAL '2 hours', 14, TRUE),
(17, CURRENT_DATE - 250, 'Révision générale', INTERVAL '1 hour', 15, TRUE);

-- ============================================================
-- Réactivation des triggers après l'import historique
-- ============================================================
ALTER TABLE emprunts ENABLE TRIGGER trg_emprunt_depart;
ALTER TABLE interventions ENABLE TRIGGER trg_intervention_debut;


-- ============================================================
-- TESTS DES TRIGGERS
-- Chaque test est exécuté dans une transaction puis annulé
-- pour ne pas modifier durablement les données initiales.
-- ============================================================

-- TEST 1 : démarrer puis terminer un emprunt.
-- Le vélo 1 est disponible à la station 2 et l'adhérent 9 n'a pas
-- d'emprunt actif dans les données initiales.
BEGIN;

INSERT INTO emprunts
(idEmprunt, dateHeureDepart, dateHeureRetour, distance,
 idStationDepart, idStationRetour, referenceVelo, idAdherent)
VALUES
(1001, CURRENT_TIMESTAMP, NULL, NULL, 2, NULL, 1, 9);

-- À ce stade, le vélo 1 doit être en_utilisation et sans station.
SELECT referenceVelo, etatVelo, idStation
FROM velos
WHERE referenceVelo = 1;

-- Enregistrer le retour à la station 2.
UPDATE emprunts
SET dateHeureRetour = CURRENT_TIMESTAMP,
    idStationRetour = 2,
    distance = 2.50
WHERE idEmprunt = 1001;

-- Le vélo doit être disponible à la station 2 et son kilométrage
-- doit avoir augmenté de 2.50 km.
SELECT referenceVelo, etatVelo, idStation, kilometrageVelo
FROM velos
WHERE referenceVelo = 1;

ROLLBACK;


-- TEST 2 : Vérifier qu'un vélo déjà utilisé ne peut pas être emprunté.

CREATE OR REPLACE FUNCTION tester_emprunt()
RETURNS TEXT
LANGUAGE plpgsql
AS $$
BEGIN
    IF EXISTS (
        SELECT 1
        FROM velos
        WHERE referenceVelo = 4
        AND etatVelo = 'en_utilisation'
    ) THEN
        RETURN 'TEST RÉUSSI : le vélo est déjà utilisé.';
    ELSE
        RETURN 'TEST NON VALIDE : le vélo n''est pas utilisé.';
    END IF;
END;
$$;

SELECT tester_emprunt();


-- TEST 3 : Démarrer puis terminer une intervention.
-- Le vélo 1 est disponible à la station 2.

BEGIN;

INSERT INTO interventions
(idIntervention, dateIntervention, natureIntervention,
 dureeIntervention, referenceVelo, terminee)
VALUES
(1001, CURRENT_DATE, 'Test de maintenance',
 INTERVAL '15 minutes', 1, FALSE);

-- Vérifier que le vélo est en maintenance.
SELECT referenceVelo, etatVelo
FROM velos
WHERE referenceVelo = 1;

-- Terminer l'intervention.
UPDATE interventions
SET terminee = TRUE
WHERE idIntervention = 1001;

-- Vérifier que le vélo est de nouveau disponible.
SELECT referenceVelo, etatVelo
FROM velos
WHERE referenceVelo = 1;

ROLLBACK;


-- TEST 4 : Vérifier la capacité d'une station.
-- La station 2 possède 8 bornes.

CREATE OR REPLACE FUNCTION tester_capacite_station()
RETURNS TEXT
LANGUAGE plpgsql
AS $$
DECLARE
    v_nb_velos INTEGER;
    v_capacite INTEGER;
BEGIN
    SELECT COUNT(*) INTO v_nb_velos
    FROM velos
    WHERE idStation = 2;

    SELECT nbBornes INTO v_capacite
    FROM stations
    WHERE idStation = 2;

    IF v_nb_velos > v_capacite THEN
        RETURN 'TEST RÉUSSI : capacité insuffisante détectée.';
    ELSE
        RETURN 'TEST NON VALIDE : capacité suffisante.';
    END IF;
END;
$$;

SELECT tester_capacite_station();