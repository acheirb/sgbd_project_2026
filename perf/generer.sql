-- Génération d'un jeu de données de test à l'échelle (banc d'essai de performance).
-- Usage : psql -d <base> -v n=100000 -f perf/generer.sql
-- Ajoute à la base existante (create.sql + insert.sql) :
--   n emprunts terminés sur les 365 derniers jours, n/20 adhérents, n/100 vélos, n/20 interventions.
-- Déterministe (setseed) : mêmes données à chaque exécution pour un même n.
-- Répartition uniforme (aucune station ou aucun vélo privilégié) : cas le plus défavorable
-- pour les index, qui gagnent davantage sur des données réelles très concentrées.

\set ON_ERROR_STOP on
SELECT setseed(0.42);

-- Les emprunts générés sont des trajets déjà terminés (données historiques) : les triggers de
-- départ ne les contrôlent pas de toute façon ; on les désactive pour charger plus vite.
ALTER TABLE emprunt DISABLE TRIGGER USER;

INSERT INTO adherent (nom, prenom, adresse, email, telephone, date_adhesion, id_commune)
SELECT 'Nom' || g, 'Prenom' || g, g || ' rue du Test', 'bench' || g || '@example.org',
       '06' || lpad(CAST(g AS TEXT), 8, '0'), CURRENT_DATE - (g % 300),
       c.ids[1 + g % cardinality(c.ids)]
FROM generate_series(1, :n / 20) g,
     (SELECT array_agg(id_commune ORDER BY id_commune) AS ids FROM commune) c;

-- Vélos supplémentaires : hors service, sans station (ils ne comptent donc pas dans les
-- capacités des stations), mais présents dans l'historique des emprunts.
INSERT INTO velo (reference, date_mise_service, kilometrage, etat, niveau_batterie, id_modele, id_station)
SELECT 'B' || lpad(CAST(g AS TEXT), 7, '0'), CURRENT_DATE - (g % 700), 0, 'hors_service', 50,
       (SELECT MIN(id_modele) FROM modele), NULL
FROM generate_series(1, :n / 100) g;

WITH a AS (SELECT array_agg(id_adherent) AS ids  FROM adherent),
     v AS (SELECT array_agg(reference)   AS refs FROM velo),
     s AS (SELECT array_agg(id_station)  AS ids  FROM station)
INSERT INTO emprunt (date_heure_depart, date_heure_arrivee, distance_parcourue,
                     id_adherent, reference, id_station_depart, id_station_arrivee)
SELECT x.d,
       x.d + (10 + floor(random() * 50)) * INTERVAL '1 minute',
       ROUND(CAST(0.5 + random() * 7.5 AS NUMERIC), 2),
       a.ids[1 + floor(random() * cardinality(a.ids))::int],
       v.refs[1 + floor(random() * cardinality(v.refs))::int],
       s.ids[1 + floor(random() * cardinality(s.ids))::int],
       s.ids[1 + floor(random() * cardinality(s.ids))::int]
FROM generate_series(1, :n) g
CROSS JOIN a CROSS JOIN v CROSS JOIN s
CROSS JOIN LATERAL (SELECT date_trunc('second', CURRENT_TIMESTAMP - random() * INTERVAL '365 days') AS d) x;

INSERT INTO intervention (reference, date_intervention, nature, duree_heures)
SELECT v.refs[1 + floor(random() * cardinality(v.refs))::int],
       CURRENT_DATE - floor(random() * 400)::int,
       'Révision périodique',
       ROUND(CAST(0.5 + random() * 3.5 AS NUMERIC), 2)
FROM generate_series(1, :n / 20) g,
     (SELECT array_agg(reference) AS refs FROM velo) v;

ALTER TABLE emprunt ENABLE TRIGGER USER;
ANALYZE;
