-- Consultations : chaque requête est une fonction SQL enregistrée dans la base.
-- Utilisation (psql ou PHP) :  SELECT * FROM nom_de_la_fonction(...);
-- Hypothèses : batterie min = 20 %, adhésion valable 1 an.

-- Distance (km) entre deux stations : valeur de la table distance si elle existe,
-- sinon estimation d'après les coordonnées GPS (formule de Haversine majorée de 25 %
-- pour tenir compte du tracé réel des rues, comme pour les distances du jeu de données).
-- Renvoie 0 pour une même station, NULL si une station n'existe pas.
CREATE OR REPLACE FUNCTION distance_entre(p_a INTEGER, p_b INTEGER)
RETURNS NUMERIC AS $$
    SELECT COALESCE(
        (SELECT d.distance_km FROM distance d
         WHERE d.station_a = LEAST(p_a, p_b) AND d.station_b = GREATEST(p_a, p_b)),
        (SELECT ROUND(CAST(1.25 * 2 * 6371 * asin(sqrt(
                    power(sin(radians(b.latitude - a.latitude) / 2), 2)
                  + cos(radians(a.latitude)) * cos(radians(b.latitude))
                    * power(sin(radians(b.longitude - a.longitude) / 2), 2))) AS NUMERIC), 2)
         FROM station a, station b
         WHERE a.id_station = p_a AND b.id_station = p_b));
$$ LANGUAGE SQL STABLE;

-- Stations d'une commune : capacité, vélos présents, places libres
CREATE OR REPLACE FUNCTION stations_commune(p_commune VARCHAR)
RETURNS TABLE (commune VARCHAR, station VARCHAR, nb_bornes INTEGER,
               nb_velos BIGINT, places_libres BIGINT) AS $$
    SELECT c.nom_commune, s.nom_station, s.nb_bornes, COUNT(v.reference),
           s.nb_bornes - COUNT(v.reference)
    FROM station s
    JOIN commune c   ON c.id_commune = s.id_commune
    LEFT JOIN velo v ON v.id_station = s.id_station
    WHERE c.nom_commune ILIKE '%' || p_commune || '%'
    GROUP BY c.nom_commune, s.id_station, s.nom_station, s.nb_bornes;
$$ LANGUAGE SQL;

-- Vélos disponibles d'une station, par batterie décroissante
CREATE OR REPLACE FUNCTION velos_station(p_station VARCHAR)
RETURNS TABLE (reference VARCHAR, niveau_batterie INTEGER) AS $$
    SELECT v.reference, v.niveau_batterie
    FROM velo v
    JOIN station s ON s.id_station = v.id_station
    WHERE s.nom_station = p_station AND v.etat = 'disponible'
    ORDER BY v.niveau_batterie DESC;
$$ LANGUAGE SQL;

-- Stations avec au moins p_nb vélos disponibles de batterie > p_batterie
-- (énoncé : au moins 2 vélos à plus de 50 %, valeurs par défaut)
CREATE OR REPLACE FUNCTION stations_velos_charges(p_nb INTEGER DEFAULT 2, p_batterie INTEGER DEFAULT 50)
RETURNS TABLE (nom_station VARCHAR, nb_velos BIGINT) AS $$
    SELECT s.nom_station, COUNT(*)
    FROM station s
    JOIN velo v ON v.id_station = s.id_station
    WHERE v.etat = 'disponible' AND v.niveau_batterie > p_batterie
    GROUP BY s.id_station, s.nom_station
    HAVING COUNT(*) >= p_nb
    ORDER BY COUNT(*) DESC, s.nom_station;
$$ LANGUAGE SQL;

-- Vélos en cours d'utilisation : station et heure de départ
CREATE OR REPLACE FUNCTION velos_en_cours()
RETURNS TABLE (reference VARCHAR, nom_station VARCHAR, date_heure_depart TIMESTAMP) AS $$
    SELECT e.reference, s.nom_station, e.date_heure_depart
    FROM emprunt e
    JOIN station s ON s.id_station = e.id_station_depart
    WHERE e.date_heure_arrivee IS NULL
    ORDER BY e.date_heure_depart;
$$ LANGUAGE SQL;

-- Historique des emprunts d'un adhérent
CREATE OR REPLACE FUNCTION historique_adherent(p_nom VARCHAR, p_prenom VARCHAR)
RETURNS TABLE (reference VARCHAR, depart VARCHAR, date_depart TIMESTAMP,
               arrivee VARCHAR, date_arrivee TIMESTAMP, distance NUMERIC) AS $$
    SELECT e.reference, sd.nom_station, e.date_heure_depart,
           sa.nom_station, e.date_heure_arrivee, e.distance_parcourue
    FROM emprunt e
    JOIN adherent a      ON a.id_adherent = e.id_adherent
    JOIN station sd      ON sd.id_station = e.id_station_depart
    LEFT JOIN station sa ON sa.id_station = e.id_station_arrivee
    WHERE a.nom = p_nom AND a.prenom = p_prenom
    ORDER BY e.date_heure_depart DESC;
$$ LANGUAGE SQL;

-- Adhérents ayant emprunté au moins 2 vélos différents le même jour
CREATE OR REPLACE FUNCTION adherents_multi_velos_jour()
RETURNS TABLE (nom VARCHAR, prenom VARCHAR, jour DATE, nb_velos BIGINT) AS $$
    SELECT a.nom, a.prenom, CAST(e.date_heure_depart AS DATE), COUNT(DISTINCT e.reference)
    FROM adherent a
    JOIN emprunt e ON e.id_adherent = a.id_adherent
    GROUP BY a.id_adherent, a.nom, a.prenom, CAST(e.date_heure_depart AS DATE)
    HAVING COUNT(DISTINCT e.reference) >= 2
    ORDER BY CAST(e.date_heure_depart AS DATE) DESC, a.nom;
$$ LANGUAGE SQL;

-- Vélos jamais empruntés
CREATE OR REPLACE FUNCTION velos_jamais_empruntes()
RETURNS TABLE (reference VARCHAR, date_mise_service DATE, etat VARCHAR) AS $$
    SELECT v.reference, v.date_mise_service, v.etat
    FROM velo v
    WHERE NOT EXISTS (SELECT 1 FROM emprunt e WHERE e.reference = v.reference)
    ORDER BY v.reference;
$$ LANGUAGE SQL;

-- Vélos en maintenance avec leur dernière intervention
CREATE OR REPLACE FUNCTION velos_en_maintenance()
RETURNS TABLE (reference VARCHAR, date_intervention DATE, nature VARCHAR, duree_heures NUMERIC) AS $$
    SELECT v.reference, i.date_intervention, i.nature, i.duree_heures
    FROM velo v
    LEFT JOIN intervention i ON i.reference = v.reference
     AND i.id_intervention = (SELECT i2.id_intervention FROM intervention i2
                              WHERE i2.reference = v.reference
                              ORDER BY i2.date_intervention DESC, i2.id_intervention DESC
                              LIMIT 1)
    WHERE v.etat = 'maintenance'
    ORDER BY v.reference;
$$ LANGUAGE SQL;

-- Adhésion d'un adhérent : date de fin, date de résiliation éventuelle et validité
CREATE OR REPLACE FUNCTION adhesion(p_nom VARCHAR, p_prenom VARCHAR)
RETURNS TABLE (date_adhesion DATE, date_fin DATE, date_resiliation DATE, valide BOOLEAN) AS $$
    SELECT a.date_adhesion, CAST(a.date_adhesion + INTERVAL '1 year' AS DATE),
           a.date_resiliation, adhesion_valide(a.id_adherent)
    FROM adherent a
    WHERE a.nom = p_nom AND a.prenom = p_prenom;
$$ LANGUAGE SQL;

-- Vélos empruntables (disponible, batterie >= batterie_min()), les plus récents d'abord
CREATE OR REPLACE FUNCTION velos_empruntables()
RETURNS TABLE (reference VARCHAR, nom_station VARCHAR, niveau_batterie INTEGER, date_mise_service DATE) AS $$
    SELECT v.reference, s.nom_station, v.niveau_batterie, v.date_mise_service
    FROM velo v
    JOIN station s ON s.id_station = v.id_station
    WHERE v.etat = 'disponible' AND v.niveau_batterie >= batterie_min()
    ORDER BY v.date_mise_service DESC, v.reference;
$$ LANGUAGE SQL;

-- Durée (en minutes) de chaque trajet terminé
CREATE OR REPLACE FUNCTION durees_trajets()
RETURNS TABLE (id_emprunt INTEGER, reference VARCHAR, distance_parcourue NUMERIC, duree_min NUMERIC) AS $$
    SELECT e.id_emprunt, e.reference, e.distance_parcourue,
           ROUND(CAST(EXTRACT(EPOCH FROM e.date_heure_arrivee - e.date_heure_depart) / 60 AS NUMERIC), 1)
    FROM emprunt e
    WHERE e.date_heure_arrivee IS NOT NULL
    ORDER BY e.id_emprunt;
$$ LANGUAGE SQL;
