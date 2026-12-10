-- Emprunter un vélo : la station de départ est celle où le vélo est garé.
-- Les règles (disponibilité, batterie, adhésion...) sont contrôlées par trg_emprunt_depart.
CREATE OR REPLACE FUNCTION emprunter(p_id_adherent INTEGER, p_reference VARCHAR)
RETURNS INTEGER AS $$
    INSERT INTO emprunt (id_adherent, reference, id_station_depart)
    SELECT p_id_adherent, v.reference, v.id_station FROM velo v WHERE v.reference = p_reference
    RETURNING id_emprunt;
$$ LANGUAGE SQL;

-- Restituer un vélo dans une station. Sans distance précisée, on prend celle entre les
-- deux stations (table distance, sinon estimation GPS : voir distance_entre dans consult.sql).
-- Le vélo est ensuite garé et son kilométrage mis à jour par trg_emprunt_arrivee.
CREATE OR REPLACE FUNCTION restituer(p_reference VARCHAR, p_station INTEGER, p_distance NUMERIC DEFAULT NULL)
RETURNS INTEGER AS $$
    UPDATE emprunt e
    SET id_station_arrivee = p_station,
        date_heure_arrivee = clock_timestamp(),
        distance_parcourue = COALESCE(p_distance, distance_entre(e.id_station_depart, p_station))
    WHERE e.reference = p_reference AND e.date_heure_arrivee IS NULL
    RETURNING e.id_emprunt;
$$ LANGUAGE SQL;

-- Mettre un vélo en maintenance et enregistrer l'intervention (date du jour).
-- Le vélo quitte sa station. Refusé s'il est en cours d'utilisation.
-- Renvoie l'identifiant de l'intervention créée.
CREATE OR REPLACE FUNCTION mettre_en_maintenance(p_reference VARCHAR, p_nature VARCHAR, p_duree NUMERIC)
RETURNS INTEGER AS $$
DECLARE
    v_etat velo.etat%TYPE;
    v_id   INTEGER;
BEGIN
    SELECT etat INTO v_etat FROM velo WHERE reference = p_reference FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Vélo % inconnu', p_reference;
    END IF;
    IF v_etat = 'en_utilisation' THEN
        RAISE EXCEPTION 'Le vélo % est en cours d''utilisation', p_reference;
    END IF;

    UPDATE velo SET etat = 'maintenance', id_station = NULL WHERE reference = p_reference;
    INSERT INTO intervention (date_intervention, nature, duree_heures, reference)
    VALUES (CURRENT_DATE, p_nature, p_duree, p_reference)
    RETURNING id_intervention INTO v_id;
    RETURN v_id;
END;
$$ LANGUAGE plpgsql;

-- Remettre en service un vélo en maintenance : il est garé dans la station indiquée
-- (capacité contrôlée par trg_velo_capacite).
CREATE OR REPLACE FUNCTION terminer_maintenance(p_reference VARCHAR, p_station INTEGER)
RETURNS VOID AS $$
DECLARE
    v_etat velo.etat%TYPE;
BEGIN
    SELECT etat INTO v_etat FROM velo WHERE reference = p_reference FOR UPDATE;
    IF v_etat IS DISTINCT FROM 'maintenance' THEN
        RAISE EXCEPTION 'Le vélo % n''est pas en maintenance (état : %)', p_reference, v_etat;
    END IF;
    UPDATE velo SET etat = 'disponible', id_station = p_station WHERE reference = p_reference;
END;
$$ LANGUAGE plpgsql;

-- Renouveler l'adhésion d'un adhérent : elle repart de la date du jour pour un an
-- (hypothèse : une seule date d'adhésion est conservée, l'ancienne est écrasée).
-- Une adhésion résiliée est réactivée. Renvoie la nouvelle date de fin.
CREATE OR REPLACE FUNCTION renouveler_adhesion(p_id_adherent INTEGER)
RETURNS DATE AS $$
    UPDATE adherent SET date_adhesion = CURRENT_DATE, date_resiliation = NULL
    WHERE id_adherent = p_id_adherent
    RETURNING CAST(date_adhesion + INTERVAL '1 year' AS DATE);
$$ LANGUAGE SQL;

-- Résilier l'adhésion d'un adhérent, avec effet immédiat. L'adhérent et son historique
-- sont conservés ; renouveler_adhesion le réactive. Refusé s'il a un emprunt en cours
-- ou si l'adhésion est déjà résiliée. Renvoie la date de résiliation.
CREATE OR REPLACE FUNCTION resilier_adhesion(p_id_adherent INTEGER)
RETURNS DATE AS $$
DECLARE
    v_resiliation adherent.date_resiliation%TYPE;
BEGIN
    SELECT date_resiliation INTO v_resiliation
    FROM adherent WHERE id_adherent = p_id_adherent FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Adhérent % inconnu', p_id_adherent;
    END IF;
    IF v_resiliation IS NOT NULL THEN
        RAISE EXCEPTION 'L''adhésion de l''adhérent % est déjà résiliée (le %)', p_id_adherent, v_resiliation;
    END IF;
    IF EXISTS (SELECT 1 FROM emprunt WHERE id_adherent = p_id_adherent AND date_heure_arrivee IS NULL) THEN
        RAISE EXCEPTION 'L''adhérent % a un emprunt en cours', p_id_adherent;
    END IF;
    UPDATE adherent SET date_resiliation = CURRENT_DATE WHERE id_adherent = p_id_adherent;
    RETURN CURRENT_DATE;
END;
$$ LANGUAGE plpgsql;

-- Rééquilibrer : déplacer jusqu'à p_nb vélos disponibles (les mieux chargés d'abord)
-- d'une station vers une autre. La capacité de la station d'arrivée est contrôlée par
-- trg_velo_capacite : si elle est dépassée, aucun vélo n'est déplacé.
-- Renvoie le nombre de vélos déplacés.
CREATE OR REPLACE FUNCTION deplacer_velos(p_depart INTEGER, p_arrivee INTEGER, p_nb INTEGER)
RETURNS INTEGER AS $$
    WITH choisis AS (
        SELECT reference FROM velo
        WHERE id_station = p_depart AND etat = 'disponible'
        ORDER BY niveau_batterie DESC
        LIMIT p_nb
        FOR UPDATE
    ),
    deplaces AS (
        UPDATE velo SET id_station = p_arrivee
        WHERE reference IN (SELECT reference FROM choisis)
        RETURNING reference
    )
    SELECT CAST(COUNT(*) AS INTEGER) FROM deplaces;
$$ LANGUAGE SQL;

-- ---------------------------------------------------------------------------
-- Ajouts
-- ---------------------------------------------------------------------------

-- Ajouter une commune. Renvoie son identifiant.
CREATE OR REPLACE FUNCTION ajouter_commune(p_nom VARCHAR, p_code_postal VARCHAR)
RETURNS INTEGER AS $$
    INSERT INTO commune (nom_commune, code_postal) VALUES (p_nom, p_code_postal)
    RETURNING id_commune;
$$ LANGUAGE SQL;

-- Ajouter une station dans une commune existante (désignée par son nom).
-- Renvoie l'identifiant de la station. Les distances vers les autres stations sont
-- fournies à la demande par distance_entre (estimation GPS).
CREATE OR REPLACE FUNCTION ajouter_station(p_nom VARCHAR, p_adresse VARCHAR, p_latitude NUMERIC,
                                           p_longitude NUMERIC, p_nb_bornes INTEGER, p_commune VARCHAR)
RETURNS INTEGER AS $$
DECLARE
    v_commune commune.id_commune%TYPE;
    v_id      INTEGER;
BEGIN
    SELECT id_commune INTO v_commune FROM commune WHERE nom_commune = p_commune;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Commune % inconnue (utiliser ajouter_commune)', p_commune;
    END IF;
    INSERT INTO station (nom_station, adresse_station, latitude, longitude, nb_bornes, id_commune)
    VALUES (p_nom, p_adresse, p_latitude, p_longitude, p_nb_bornes, v_commune)
    RETURNING id_station INTO v_id;
    RETURN v_id;
END;
$$ LANGUAGE plpgsql;

-- Ajouter un vélo neuf (disponible, garé dans la station indiquée, mis en service
-- aujourd'hui). Capacité de la station contrôlée par trg_velo_capacite.
-- Renvoie la référence du vélo.
CREATE OR REPLACE FUNCTION ajouter_velo(p_reference VARCHAR, p_id_modele INTEGER, p_station INTEGER,
                                        p_batterie INTEGER DEFAULT 100)
RETURNS VARCHAR AS $$
    INSERT INTO velo (reference, date_mise_service, etat, niveau_batterie, id_modele, id_station)
    VALUES (p_reference, CURRENT_DATE, 'disponible', p_batterie, p_id_modele, p_station)
    RETURNING reference;
$$ LANGUAGE SQL;

-- Inscrire un adhérent (commune désignée par son nom, adhésion à la date du jour).
-- Renvoie l'identifiant de l'adhérent.
CREATE OR REPLACE FUNCTION ajouter_adherent(p_nom VARCHAR, p_prenom VARCHAR, p_adresse VARCHAR,
                                            p_email VARCHAR, p_telephone VARCHAR, p_commune VARCHAR)
RETURNS INTEGER AS $$
DECLARE
    v_commune commune.id_commune%TYPE;
    v_id      INTEGER;
BEGIN
    SELECT id_commune INTO v_commune FROM commune WHERE nom_commune = p_commune;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Commune % inconnue (utiliser ajouter_commune)', p_commune;
    END IF;
    INSERT INTO adherent (nom, prenom, adresse, email, telephone, id_commune)
    VALUES (p_nom, p_prenom, p_adresse, p_email, p_telephone, v_commune)
    RETURNING id_adherent INTO v_id;
    RETURN v_id;
END;
$$ LANGUAGE plpgsql;

-- ---------------------------------------------------------------------------
-- Modifications
-- ---------------------------------------------------------------------------

-- Mettre à jour le niveau de batterie d'un vélo (recharge ou relevé). Renvoie le nouveau niveau.
CREATE OR REPLACE FUNCTION modifier_batterie(p_reference VARCHAR, p_niveau INTEGER)
RETURNS INTEGER AS $$
    UPDATE velo SET niveau_batterie = p_niveau WHERE reference = p_reference
    RETURNING niveau_batterie;
$$ LANGUAGE SQL;

-- Modifier les coordonnées d'un adhérent : un paramètre NULL laisse la valeur inchangée.
CREATE OR REPLACE FUNCTION modifier_adherent(p_id_adherent INTEGER, p_email VARCHAR DEFAULT NULL,
                                             p_telephone VARCHAR DEFAULT NULL, p_adresse VARCHAR DEFAULT NULL)
RETURNS INTEGER AS $$
    UPDATE adherent
    SET email     = COALESCE(p_email, email),
        telephone = COALESCE(p_telephone, telephone),
        adresse   = COALESCE(p_adresse, adresse)
    WHERE id_adherent = p_id_adherent
    RETURNING id_adherent;
$$ LANGUAGE SQL;

-- Modifier la capacité d'une station (refusé sous le nombre de vélos présents :
-- trigger trg_station_bornes).
CREATE OR REPLACE FUNCTION modifier_capacite(p_station INTEGER, p_nb_bornes INTEGER)
RETURNS INTEGER AS $$
    UPDATE station SET nb_bornes = p_nb_bornes WHERE id_station = p_station
    RETURNING nb_bornes;
$$ LANGUAGE SQL;

-- Mettre un vélo hors service (retiré de sa station, sans intervention de maintenance).
-- Refusé s'il est en cours d'utilisation.
CREATE OR REPLACE FUNCTION mettre_hors_service(p_reference VARCHAR)
RETURNS VOID AS $$
DECLARE
    v_etat velo.etat%TYPE;
BEGIN
    SELECT etat INTO v_etat FROM velo WHERE reference = p_reference FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Vélo % inconnu', p_reference;
    END IF;
    IF v_etat = 'en_utilisation' THEN
        RAISE EXCEPTION 'Le vélo % est en cours d''utilisation', p_reference;
    END IF;
    UPDATE velo SET etat = 'hors_service', id_station = NULL WHERE reference = p_reference;
END;
$$ LANGUAGE plpgsql;

-- Remettre en service un vélo hors service : il est garé dans la station indiquée
-- (capacité contrôlée par trg_velo_capacite).
CREATE OR REPLACE FUNCTION remettre_en_service(p_reference VARCHAR, p_station INTEGER)
RETURNS VOID AS $$
DECLARE
    v_etat velo.etat%TYPE;
BEGIN
    SELECT etat INTO v_etat FROM velo WHERE reference = p_reference FOR UPDATE;
    IF v_etat IS DISTINCT FROM 'hors_service' THEN
        RAISE EXCEPTION 'Le vélo % n''est pas hors service (état : %)', p_reference, v_etat;
    END IF;
    UPDATE velo SET etat = 'disponible', id_station = p_station WHERE reference = p_reference;
END;
$$ LANGUAGE plpgsql;

-- ---------------------------------------------------------------------------
-- Suppressions
-- Les emprunts et interventions sont de l'historique : on ne le détruit pas.
-- ---------------------------------------------------------------------------

-- Supprimer un adhérent. Refusé s'il a un emprunt en cours. Sans historique, la ligne
-- est supprimée ; sinon elle est anonymisée (les emprunts passés restent exploitables
-- pour les statistiques). Renvoie 'supprimé' ou 'anonymisé'.
CREATE OR REPLACE FUNCTION supprimer_adherent(p_id_adherent INTEGER)
RETURNS VARCHAR AS $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM adherent WHERE id_adherent = p_id_adherent) THEN
        RAISE EXCEPTION 'Adhérent % inconnu', p_id_adherent;
    END IF;
    IF EXISTS (SELECT 1 FROM emprunt WHERE id_adherent = p_id_adherent AND date_heure_arrivee IS NULL) THEN
        RAISE EXCEPTION 'L''adhérent % a un emprunt en cours', p_id_adherent;
    END IF;
    IF EXISTS (SELECT 1 FROM emprunt WHERE id_adherent = p_id_adherent) THEN
        UPDATE adherent
        SET nom = 'Anonyme', prenom = 'Anonyme', adresse = 'Supprimée',
            email = 'anonyme-' || id_adherent || '@supprime.invalid', telephone = '0000000000',
            date_resiliation = COALESCE(date_resiliation, CURRENT_DATE)
        WHERE id_adherent = p_id_adherent;
        RETURN 'anonymisé';
    END IF;
    DELETE FROM adherent WHERE id_adherent = p_id_adherent;
    RETURN 'supprimé';
END;
$$ LANGUAGE plpgsql;

-- Supprimer un vélo. Refusé s'il est en cours d'utilisation. Sans historique
-- (emprunts, interventions), la ligne est supprimée ; sinon le vélo est retiré
-- définitivement du service (hors_service, sans station). Renvoie 'supprimé' ou 'retiré'.
CREATE OR REPLACE FUNCTION supprimer_velo(p_reference VARCHAR)
RETURNS VARCHAR AS $$
DECLARE
    v_etat velo.etat%TYPE;
BEGIN
    SELECT etat INTO v_etat FROM velo WHERE reference = p_reference FOR UPDATE;
    IF NOT FOUND THEN
        RAISE EXCEPTION 'Vélo % inconnu', p_reference;
    END IF;
    IF v_etat = 'en_utilisation' THEN
        RAISE EXCEPTION 'Le vélo % est en cours d''utilisation', p_reference;
    END IF;
    IF EXISTS (SELECT 1 FROM emprunt WHERE reference = p_reference)
       OR EXISTS (SELECT 1 FROM intervention WHERE reference = p_reference) THEN
        UPDATE velo SET etat = 'hors_service', id_station = NULL WHERE reference = p_reference;
        RETURN 'retiré';
    END IF;
    DELETE FROM velo WHERE reference = p_reference;
    RETURN 'supprimé';
END;
$$ LANGUAGE plpgsql;

-- Supprimer une station (et ses distances). Refusé si des vélos y sont garés
-- (les déplacer d'abord avec deplacer_velos) ou si elle apparaît dans l'historique
-- des emprunts.
CREATE OR REPLACE FUNCTION supprimer_station(p_station INTEGER)
RETURNS VOID AS $$
BEGIN
    IF NOT EXISTS (SELECT 1 FROM station WHERE id_station = p_station) THEN
        RAISE EXCEPTION 'Station % inconnue', p_station;
    END IF;
    IF EXISTS (SELECT 1 FROM velo WHERE id_station = p_station) THEN
        RAISE EXCEPTION 'La station % contient encore des vélos', p_station;
    END IF;
    IF EXISTS (SELECT 1 FROM emprunt
               WHERE id_station_depart = p_station OR id_station_arrivee = p_station) THEN
        RAISE EXCEPTION 'La station % apparaît dans l''historique des emprunts', p_station;
    END IF;
    DELETE FROM distance WHERE station_a = p_station OR station_b = p_station;
    DELETE FROM station WHERE id_station = p_station;
END;
$$ LANGUAGE plpgsql;
