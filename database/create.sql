-- ===============================================
-- 1. Création des tables + contraintes
-- ===============================================

-- 1.1. TABLE COMMUNES

CREATE TABLE communes (
    idCommune INTEGER PRIMARY KEY,
    nomCommune VARCHAR(255) NOT NULL UNIQUE
);


-- 1.2. TABLE ADHERENTS

CREATE TABLE adherents (
    idAdherent INTEGER PRIMARY KEY,
    nomAdherent VARCHAR(255) NOT NULL,
    prenomAdherent VARCHAR(255) NOT NULL,
    adresseAdherent VARCHAR(255),
    emailAdherent VARCHAR(255) NOT NULL UNIQUE,
    telephoneAdherent VARCHAR(20) UNIQUE,
    dateAdhesion DATE NOT NULL DEFAULT CURRENT_DATE,
    idCommune INTEGER NOT NULL,

    CONSTRAINT fk_adherent_commune
        FOREIGN KEY (idCommune)
        REFERENCES communes(idCommune),

    CONSTRAINT ck_date_adhesion
        CHECK (dateAdhesion <= CURRENT_DATE)
);


-- 1.3. TABLE STATIONS

CREATE TABLE stations (
    idStation INTEGER PRIMARY KEY,
    nomStation VARCHAR(100) NOT NULL,
    adresseStation VARCHAR(255) NOT NULL,
    GPSStation VARCHAR(255) NOT NULL,
    nbBornes INTEGER NOT NULL,
    idCommune INTEGER NOT NULL,

    CONSTRAINT fk_station_commune
        FOREIGN KEY (idCommune)
        REFERENCES communes(idCommune),

    CONSTRAINT ck_station_nbBornes
        CHECK (nbBornes > 0)
);


-- 1.4. TABLE DISTANCES

CREATE TABLE distances (
    idStation1 INTEGER NOT NULL,
    idStation2 INTEGER NOT NULL,
    distanceKM NUMERIC(8,2) NOT NULL,

    CONSTRAINT pk_distances
        PRIMARY KEY (idStation1, idStation2),

    CONSTRAINT fk_distance_station1
        FOREIGN KEY (idStation1)
        REFERENCES stations(idStation),

    CONSTRAINT fk_distance_station2
        FOREIGN KEY (idStation2)
        REFERENCES stations(idStation),

    CONSTRAINT ck_distance_positive
        CHECK (
            idStation1 < idStation2
            AND distanceKM > 0
        )
);


-- 1.5. TABLE VELOS

CREATE TABLE velos (
    referenceVelo INTEGER PRIMARY KEY,
    marqueVelo VARCHAR(100) NOT NULL,
    modeleVelo VARCHAR(100) NOT NULL,
    etatVelo VARCHAR(30) NOT NULL,
    dateMiseEnService DATE NOT NULL,
    kilometrageVelo NUMERIC(10,2) NOT NULL DEFAULT 0,
    niveauBatterie INTEGER NOT NULL,
    idStation INTEGER DEFAULT NULL,

    CONSTRAINT fk_velo_station
        FOREIGN KEY (idStation)
        REFERENCES stations(idStation),

    CONSTRAINT ck_velo_etat
        CHECK (
            etatVelo IN (
                'disponible',
                'en_utilisation',
                'en_maintenance',
                'hors_service'
            )
        ),

    CONSTRAINT ck_velo_kilometrage
        CHECK (kilometrageVelo >= 0),

    CONSTRAINT ck_velo_batterie
        CHECK (niveauBatterie BETWEEN 0 AND 100),

    CONSTRAINT ck_velo_date
        CHECK (dateMiseEnService <= CURRENT_DATE),

    CONSTRAINT ck_velo_localisation
        CHECK (
            (etatVelo = 'disponible' AND idStation IS NOT NULL)
            OR
            (etatVelo = 'en_utilisation' AND idStation IS NULL)
            OR
            (etatVelo IN ('en_maintenance', 'hors_service'))
        )
);


-- 1.6. TABLE EMPRUNTS

CREATE TABLE emprunts (
    idEmprunt INTEGER PRIMARY KEY,

    dateHeureDepart TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    dateHeureRetour TIMESTAMP DEFAULT NULL,

    distance NUMERIC(10,2) DEFAULT NULL,

    idStationDepart INTEGER NOT NULL,
    idStationRetour INTEGER DEFAULT NULL,

    idAdherent INTEGER NOT NULL,
    referenceVelo INTEGER NOT NULL,

    CONSTRAINT fk_emprunt_station_depart
        FOREIGN KEY (idStationDepart)
        REFERENCES stations(idStation),

    CONSTRAINT fk_emprunt_station_retour
        FOREIGN KEY (idStationRetour)
        REFERENCES stations(idStation),

    CONSTRAINT fk_emprunt_adherent
        FOREIGN KEY (idAdherent)
        REFERENCES adherents(idAdherent),

    CONSTRAINT fk_emprunt_velo
        FOREIGN KEY (referenceVelo)
        REFERENCES velos(referenceVelo),

    CONSTRAINT ck_emprunt_dates
        CHECK (
            dateHeureRetour IS NULL
            OR dateHeureRetour >= dateHeureDepart
        ),

    CONSTRAINT ck_emprunt_retour
        CHECK (
            (dateHeureRetour IS NULL AND idStationRetour IS NULL)
            OR
            (dateHeureRetour IS NOT NULL AND idStationRetour IS NOT NULL)
        ),

    CONSTRAINT ck_emprunt_distance
        CHECK (
            (dateHeureRetour IS NULL AND distance IS NULL)
            OR
            (dateHeureRetour IS NOT NULL AND distance IS NOT NULL AND distance >= 0)
        )
);


-- 1.7. TABLE INTERVENTIONS

CREATE TABLE interventions (
    idIntervention INTEGER PRIMARY KEY,

    dateIntervention DATE NOT NULL DEFAULT CURRENT_DATE,

    natureIntervention VARCHAR(255) NOT NULL,

    dureeIntervention INTERVAL DEFAULT NULL,

    terminee BOOLEAN NOT NULL DEFAULT FALSE,

    referenceVelo INTEGER NOT NULL,

    CONSTRAINT fk_intervention_velo
        FOREIGN KEY (referenceVelo)
        REFERENCES velos(referenceVelo),

    CONSTRAINT ck_duree_intervention
        CHECK (
            dureeIntervention IS NULL
            OR dureeIntervention >= INTERVAL '0'
        )
);


-- ===============================================
-- Triggers (Déclencheurs)
-- ===============================================

-- ==== Garantir une seul emprunt ===

-- Un velo ne peut pas avoir plusieurs emprunts simultanes.

CREATE UNIQUE INDEX IF NOT EXISTS uq_velo_emprunt_actif
ON emprunts(referenceVelo)
WHERE dateHeureRetour IS NULL;

-- Un adherent ne peut pas avoir plusieurs emprunts simultanes.
CREATE UNIQUE INDEX IF NOT EXISTS uq_adherent_emprunt_actif
ON emprunts(idAdherent)
WHERE dateHeureRetour IS NULL;

-- ==== Gestion de la capacité des stations ===

-- TRIGGR 1 : Controler l'affectaion d'un vélo à une station 
CREATE OR REPLACE FUNCTION verifier_capacite_station()
RETURNS TRIGGER 
LANGUAGE plpgsql
AS 
$$ 
DECLARE
    v_capacite INTEGER;
    v_nombre INTEGER;
BEGIN

    -- Un velo sans station n'occupe aucune place
    IF NEW.idStation IS NULL THEN

        RETURN NEW;

    END IF;


    -- Verrouiller la station pour coordonner les affectations
    SELECT nbBornes
    INTO v_capacite
    FROM stations
    WHERE idStation = NEW.idStation
    FOR UPDATE;


    IF NOT FOUND THEN

        RAISE EXCEPTION 'Station inexistante';

    END IF;


    -- Compter les autres velos presents dans la station
    SELECT COUNT(*)
    INTO v_nombre
    FROM velos
    WHERE idStation = NEW.idStation
      AND referenceVelo <> NEW.referenceVelo;


    -- Verifier la capacite maximale
    IF v_nombre >= v_capacite THEN

        RAISE EXCEPTION
        'Station % pleine : capacite maximale = %',
        NEW.idStation, v_capacite;

    END IF;


    RETURN NEW;

END;
$$;

DROP TRIGGER IF EXISTS trg_capacite_station ON velos;

CREATE TRIGGER trg_capacite_station
BEFORE INSERT OR UPDATE OF idStation ON velos
FOR EACH ROW
EXECUTE FUNCTION verifier_capacite_station();

-- TRIGGR 2 : Controler la modification de la capacité d'une station
CREATE OR REPLACE FUNCTION verifier_modification_capacite()
RETURNS TRIGGER 
LANGUAGE plpgsql
AS 
$$ 
DECLARE
    v_nombre INTEGER;
BEGIN

    -- Verifier uniquement en cas de diminution de capacite
    IF NEW.nbBornes < OLD.nbBornes THEN

        SELECT COUNT(*)
        INTO v_nombre
        FROM velos
        WHERE idStation = OLD.idStation;


        IF v_nombre > NEW.nbBornes THEN

            RAISE EXCEPTION
            'Modification impossible : % velos presents pour une capacite de %',
            v_nombre, NEW.nbBornes;

        END IF;

    END IF;


    RETURN NEW;

END;
$$;

DROP TRIGGER IF EXISTS trg_modification_capacite ON stations;

CREATE TRIGGER trg_modification_capacite
BEFORE UPDATE OF nbBornes ON stations
FOR EACH ROW
EXECUTE FUNCTION verifier_modification_capacite();


-- ==== Gestion des emprunts ===

-- TRIGGR 3 : Vérifier et commencer un emprunt 
CREATE OR REPLACE FUNCTION commencer_emprunt() 
RETURNS TRIGGER 
LANGUAGE plpgsql
AS 
$$ 
DECLARE
    v_etat VARCHAR(30);
    v_batterie INTEGER;
    v_station INTEGER;
BEGIN
    -- Un nouvel emprunt doit commencer sans date de retour
    IF NEW.dateHeureRetour IS NOT NULL
       OR NEW.idStationRetour IS NOT NULL
       OR NEW.distance IS NOT NULL THEN

        RAISE EXCEPTION
        'Un nouvel emprunt doit commencer sans informations de retour';

    END IF;


    -- Verrouiller le velo pour eviter deux emprunts simultanes
    SELECT etatVelo, niveauBatterie, idStation
    INTO v_etat, v_batterie, v_station
    FROM velos
    WHERE referenceVelo = NEW.referenceVelo
    FOR UPDATE;


    IF NOT FOUND THEN
        RAISE EXCEPTION 'Velo inexistant';
    END IF;


    -- Verifier la disponibilite du velo
    IF v_etat <> 'disponible' THEN

        RAISE EXCEPTION
        'Le velo n''est pas disponible';

    END IF;


    -- Verifier que le velo se trouve dans la station de depart
    IF v_station IS DISTINCT FROM NEW.idStationDepart THEN

        RAISE EXCEPTION
        'Le velo ne se trouve pas dans cette station';

    END IF;


    -- Verifier le niveau de batterie : batterie minimale = 20%

    IF v_batterie < 20 THEN

        RAISE EXCEPTION
        'Batterie insuffisante (%)',
        v_batterie;

    END IF;


    -- Verifier la date de depart
    IF NEW.dateHeureDepart > CURRENT_TIMESTAMP THEN

        RAISE EXCEPTION
        'La date de depart ne peut pas etre dans le futur';

    END IF;


    -- Mettre le velo en utilisation
    UPDATE velos
    SET etatVelo = 'en_utilisation',
        idStation = NULL
    WHERE referenceVelo = NEW.referenceVelo;


    RETURN NEW;

END;
$$;

DROP TRIGGER IF EXISTS trg_emprunt_depart ON emprunts;

CREATE TRIGGER trg_emprunt_depart
BEFORE INSERT ON emprunts
FOR EACH ROW
EXECUTE FUNCTION commencer_emprunt();

-- TRIGGR 4 : Controler la modification d'un emprunt
-- un emprunt ne peut etre modifie que pour enregistrer son retour 
CREATE OR REPLACE FUNCTION verifier_modification_emprunt()
RETURNS TRIGGER 
LANGUAGE plpgsql
AS 
$$ 
BEGIN
    IF OLD.dateHeureRetour IS NOT NULL THEN

        RAISE EXCEPTION
        'Impossible de modifier un emprunt deja termine';

    END IF;
  -- Les informations du depart sont immuables
    IF NEW.idEmprunt IS DISTINCT FROM OLD.idEmprunt
       OR NEW.idAdherent IS DISTINCT FROM OLD.idAdherent
       OR NEW.referenceVelo IS DISTINCT FROM OLD.referenceVelo
       OR NEW.idStationDepart IS DISTINCT FROM OLD.idStationDepart
       OR NEW.dateHeureDepart IS DISTINCT FROM OLD.dateHeureDepart THEN

        RAISE EXCEPTION
        'Les informations initiales de l''emprunt ne peuvent pas etre modifiees';

    END IF;


    -- Une modification doit obligatoirement correspondre a l'enregistrement d'un retour
    IF NEW.dateHeureRetour IS NULL THEN

        RAISE EXCEPTION
        'Un emprunt actif ne peut etre modifie que lors du retour';

    END IF;


    -- Verifier la date de retour.
    IF NEW.dateHeureRetour < OLD.dateHeureDepart THEN

        RAISE EXCEPTION
        'La date de retour doit etre posterieure au depart';

    END IF;


    IF NEW.dateHeureRetour > CURRENT_TIMESTAMP THEN

        RAISE EXCEPTION
        'La date de retour ne peut pas etre dans le futur';

    END IF;
    RETURN NEW;
END;
$$;

DROP TRIGGER IF EXISTS trg_verifier_modification_emprunt ON emprunts;

CREATE TRIGGER trg_verifier_modification_emprunt
BEFORE UPDATE ON emprunts
FOR EACH ROW
EXECUTE FUNCTION verifier_modification_emprunt();

-- TRIGGR 5 : Terminer un emprunt et gérer le retour 
CREATE OR REPLACE FUNCTION terminer_emprunt()
RETURNS TRIGGER 
LANGUAGE plpgsql
AS 
$$ 
BEGIN

    -- Detecter le passage d'un emprunt actif a termine
    IF OLD.dateHeureRetour IS NULL
       AND NEW.dateHeureRetour IS NOT NULL THEN

        -- Remettre le velo dans la station d'arrivee
        -- Le trigger de capacite sera execute automatiquement

        UPDATE velos
        SET etatVelo = 'disponible',
            idStation = NEW.idStationRetour,
            kilometrageVelo = kilometrageVelo + NEW.distance
        WHERE referenceVelo = NEW.referenceVelo
          AND etatVelo = 'en_utilisation'
          AND idStation IS NULL;

        -- Verifier que le velo a bien ete mis a jour
        IF NOT FOUND THEN

            RAISE EXCEPTION
            'Impossible de restituer le velo : etat incoherent';

        END IF;

    END IF;


    RETURN NEW;

END;
$$;

DROP TRIGGER IF EXISTS trg_emprunt_retour ON emprunts;

CREATE TRIGGER trg_emprunt_retour
AFTER UPDATE OF dateHeureRetour ON emprunts
FOR EACH ROW
EXECUTE FUNCTION terminer_emprunt();

-- ==== Gestion de la maintenance ===

-- TRIGGR 6 : Commencer une intervention de maintenance
CREATE OR REPLACE FUNCTION commencer_maintenance()
RETURNS TRIGGER 
LANGUAGE plpgsql
AS 
$$ 
DECLARE
  v_etat VARCHAR(30);
BEGIN

    -- Verrouiller le velo
    SELECT etatVelo
    INTO v_etat
    FROM velos
    WHERE referenceVelo = NEW.referenceVelo
    FOR UPDATE;


    IF NOT FOUND THEN

        RAISE EXCEPTION 'Velo inexistant';

    END IF;


    -- Un velo en utilisation ne peut pas etre en maintenance
    IF v_etat = 'en_utilisation' THEN

        RAISE EXCEPTION
        'Impossible : le velo est actuellement utilise';

    END IF;


    -- Une nouvelle intervention doit commencer en cours
    IF NEW.terminee = TRUE THEN

        RAISE EXCEPTION
        'Une nouvelle intervention doit commencer non terminee';

    END IF;


    -- Verifier la date de l'intervention
    IF NEW.dateIntervention > CURRENT_DATE THEN

        RAISE EXCEPTION
        'La date de l''intervention ne peut pas etre dans le futur';

    END IF;


    -- Le velo passe en maintenance
    UPDATE velos
    SET etatVelo = 'en_maintenance'
    WHERE referenceVelo = NEW.referenceVelo;


    RETURN NEW;

END;
$$;

DROP TRIGGER IF EXISTS trg_intervention_debut ON interventions;

CREATE TRIGGER trg_intervention_debut
BEFORE INSERT ON interventions
FOR EACH ROW
EXECUTE FUNCTION commencer_maintenance();

-- TRIGGR 7 : Terminer une intervention en maintenance
CREATE OR REPLACE FUNCTION terminer_maintenance()
RETURNS TRIGGER 
LANGUAGE plpgsql
AS 
$$ 
DECLARE
    v_autres_interventions INTEGER;
    v_station INTEGER;
    v_etat VARCHAR(30);
BEGIN

    -- Detecter la fin d'une intervention
    IF OLD.terminee = FALSE AND NEW.terminee = TRUE THEN


        -- Verrouiller le velo concerne
        SELECT idStation, etatVelo
        INTO v_station, v_etat
        FROM velos
        WHERE referenceVelo = NEW.referenceVelo
        FOR UPDATE;


        -- Compter les autres interventions encore en cours
        SELECT COUNT(*)
        INTO v_autres_interventions
        FROM interventions
        WHERE referenceVelo = NEW.referenceVelo
          AND idIntervention <> NEW.idIntervention
          AND terminee = FALSE;


        -- Le velo peut retrouver son etat normal uniquement si aucune intervention ne reste active
        IF v_autres_interventions = 0
           AND v_etat = 'en_maintenance' THEN


            IF v_station IS NOT NULL THEN

                -- Le velo est toujours dans une station
                UPDATE velos
                SET etatVelo = 'disponible'
                WHERE referenceVelo = NEW.referenceVelo;

            ELSE

                -- Le velo n'a pas de station : il reste hors service.
                UPDATE velos
                SET etatVelo = 'hors_service'
                WHERE referenceVelo = NEW.referenceVelo;

            END IF;

        END IF;

    END IF;


    RETURN NEW;

END;
$$;

DROP TRIGGER IF EXISTS trg_intervention_fin ON interventions;

CREATE TRIGGER trg_intervention_fin
AFTER UPDATE ON interventions
FOR EACH ROW
EXECUTE FUNCTION terminer_maintenance();