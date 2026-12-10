-- Configuration « AVANT » du banc d'essai : on retire les index de performance de create.sql.
-- Les index uniques partiels (uq_emprunt_*) et les clés primaires restent : ils portent des
-- règles de gestion, pas de l'optimisation.
DROP INDEX IF EXISTS idx_emprunt_depart;
DROP INDEX IF EXISTS idx_emprunt_reference;
DROP INDEX IF EXISTS idx_emprunt_adherent;
DROP INDEX IF EXISTS idx_emprunt_station_depart;
DROP INDEX IF EXISTS idx_emprunt_station_arrivee;
DROP INDEX IF EXISTS idx_intervention_velo;
DROP INDEX IF EXISTS idx_velo_station_etat;
DROP INDEX IF EXISTS idx_station_commune;
