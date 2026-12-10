-- Plans d'exécution (pages lues : « Buffers: shared hit/read ») de trois requêtes représentatives.
-- Les requêtes sont écrites à plat (les fonctions SQL cachent leur plan).
\echo '=== P1. Historique d''un adhérent (filtre sur id_adherent) ==='
EXPLAIN (ANALYZE, BUFFERS, COSTS OFF)
SELECT e.reference, e.date_heure_depart FROM emprunt e
WHERE e.id_adherent = (SELECT id_adherent FROM adherent WHERE nom = 'Nom50' AND prenom = 'Prenom50')
ORDER BY e.date_heure_depart DESC;

\echo '=== P2. Distances d''une semaine (filtre sur une plage de dates) ==='
EXPLAIN (ANALYZE, BUFFERS, COSTS OFF)
SELECT reference, SUM(distance_parcourue), AVG(distance_parcourue) FROM emprunt
WHERE date_heure_depart >= date_trunc('week', CURRENT_DATE - 7)
  AND date_heure_depart <  date_trunc('week', CURRENT_DATE - 7) + INTERVAL '7 days'
GROUP BY reference;

\echo '=== P3. Départs d''une station sur 30 jours (classement) ==='
EXPLAIN (ANALYZE, BUFFERS, COSTS OFF)
SELECT COUNT(*) FROM emprunt
WHERE id_station_depart = 5 AND date_heure_depart >= CURRENT_DATE - INTERVAL '30 days';
