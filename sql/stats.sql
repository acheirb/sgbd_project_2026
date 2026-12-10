-- Statistiques : chaque requête est une fonction SQL, enregistrée dans la base.
-- Utilisation (psql ou PHP) :  SELECT * FROM nom_de_la_fonction(...);

-- Par vélo : nombre total d'emprunts (depuis toujours) et, sur les 30 derniers jours,
-- nombre d'emprunts et d'adhérents distincts. Les vélos jamais empruntés restent listés (à 0).
CREATE OR REPLACE FUNCTION nb_total_emprunts()
RETURNS TABLE (reference VARCHAR, emprunts_total BIGINT, emprunts_30j BIGINT, adherents_30j BIGINT) AS $$
    SELECT v.reference,
           COUNT(emp.id_emprunt),
           COUNT(emp.id_emprunt) FILTER (WHERE emp.date_heure_depart >= CURRENT_DATE - INTERVAL '30 days'),
           COUNT(DISTINCT emp.id_adherent) FILTER (WHERE emp.date_heure_depart >= CURRENT_DATE - INTERVAL '30 days')
    FROM velo v
    LEFT JOIN emprunt emp ON emp.reference = v.reference
    GROUP BY v.reference
    ORDER BY v.reference;
$$ LANGUAGE SQL;

-- Distance totale et moyenne par vélo sur la semaine (ISO, du lundi au dimanche) contenant p_date
CREATE OR REPLACE FUNCTION distances_semaine(p_date DATE)
RETURNS TABLE (reference VARCHAR, distance_totale NUMERIC, distance_moyenne NUMERIC) AS $$
    SELECT v.reference, ROUND(SUM(emp.distance_parcourue), 2), ROUND(AVG(emp.distance_parcourue), 2)
    FROM velo v
    JOIN emprunt emp ON emp.reference = v.reference
                    AND emp.date_heure_depart >= date_trunc('week', p_date)
                    AND emp.date_heure_depart <  date_trunc('week', p_date) + INTERVAL '7 days'
    GROUP BY v.reference
    ORDER BY v.reference;
$$ LANGUAGE SQL;

-- Vélos ayant fait au moins 10 trajets terminés sur les 30 derniers jours
CREATE OR REPLACE FUNCTION utilisation_velos()
RETURNS TABLE (reference VARCHAR, date_mise_service DATE, kilometrage NUMERIC, etat VARCHAR,
               niveau_batterie INTEGER, id_modele INTEGER, id_station INTEGER,
               nb_trajets BIGINT) AS $$
    SELECT v.reference, v.date_mise_service, v.kilometrage, v.etat,
           v.niveau_batterie, v.id_modele, v.id_station,
           COUNT(e.id_station_arrivee)
    FROM velo v
    JOIN emprunt e ON e.reference = v.reference
    WHERE e.date_heure_depart >= CURRENT_DATE - INTERVAL '30 days'
    GROUP BY v.reference
    HAVING COUNT(e.id_station_arrivee) >= 10
    ORDER BY COUNT(e.id_station_arrivee) DESC;
$$ LANGUAGE SQL;

-- Nombre de départs et d'arrivées par station pour un mois (1 à 12) d'une année donnée
-- (année en cours par défaut)
CREATE OR REPLACE FUNCTION frequentation_stations(
    p_mois  INTEGER,
    p_annee INTEGER DEFAULT CAST(EXTRACT(YEAR FROM CURRENT_DATE) AS INTEGER))
RETURNS TABLE (id_station INTEGER, nom_station VARCHAR, nb_departs BIGINT, nb_arrivees BIGINT) AS $$
    SELECT s.id_station, s.nom_station,
        (SELECT COUNT(*) FROM emprunt e
         WHERE e.id_station_depart = s.id_station
           AND e.date_heure_depart >= make_date(p_annee, p_mois, 1)
           AND e.date_heure_depart <  make_date(p_annee, p_mois, 1) + INTERVAL '1 month'),
        (SELECT COUNT(*) FROM emprunt e
         WHERE e.id_station_arrivee = s.id_station
           AND e.date_heure_arrivee >= make_date(p_annee, p_mois, 1)
           AND e.date_heure_arrivee <  make_date(p_annee, p_mois, 1) + INTERVAL '1 month')
    FROM station s
    ORDER BY s.id_station;
$$ LANGUAGE SQL;

-- Nombre d'interventions et durée d'indisponibilité par vélo sur la dernière année
CREATE OR REPLACE FUNCTION stats_maintenance()
RETURNS TABLE (reference VARCHAR, nb_interventions BIGINT, duree_indisponibilite NUMERIC) AS $$
    SELECT i.reference, COUNT(*), SUM(i.duree_heures)
    FROM intervention i
    WHERE i.date_intervention >= CURRENT_DATE - INTERVAL '1 year'
    GROUP BY i.reference
    ORDER BY COUNT(*) DESC;
$$ LANGUAGE SQL;

-- Top 3 des stations par commune (nombre de départs sur 30 jours)
CREATE OR REPLACE FUNCTION classement_stations()
RETURNS TABLE (nom_commune VARCHAR, nom_station VARCHAR, nb_departs BIGINT) AS $$
    SELECT t.nom_commune, t.nom_station, t.nb_departs FROM (
        SELECT c.nom_commune, s.nom_station, COUNT(e.id_emprunt) AS nb_departs,
               RANK() OVER (PARTITION BY c.id_commune ORDER BY COUNT(e.id_emprunt) DESC) AS rang
        FROM station s
        JOIN commune c ON c.id_commune = s.id_commune
        LEFT JOIN emprunt e ON e.id_station_depart = s.id_station
                           AND e.date_heure_depart >= CURRENT_DATE - INTERVAL '30 days'
        GROUP BY c.id_commune, c.nom_commune, s.id_station, s.nom_station
    ) AS t
    WHERE t.rang <= 3
    ORDER BY t.nom_commune, t.nb_departs DESC;
$$ LANGUAGE SQL;
