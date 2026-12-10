
\set ON_ERROR_STOP off
\pset footer off

\echo
\echo '=========================================================================='
\echo ' A. DÉPART D''UN EMPRUNT  (trigger trg_emprunt_depart + index uniques)'
\echo '=========================================================================='

\echo
\echo '--- A1. Emprunt valide : l''adhérent 1 prend V0002 (station 9, batterie 80 %)'
\echo 'ATTENDU : un id_emprunt ; le vélo passe en_utilisation et n''a plus de station'
BEGIN;
SELECT emprunter(1, 'V0002') AS id_emprunt;
SELECT reference, etat, id_station FROM velo WHERE reference = 'V0002';
ROLLBACK;

\echo
\echo '--- A2. Vélo déjà en cours d''utilisation : l''adhérent 2 prend V0002 juste après'
\echo 'ATTENDU : ERREUR « Le vélo V0002 n''est pas disponible (état : en_utilisation) »'
BEGIN;
SELECT emprunter(1, 'V0002');
SELECT emprunter(2, 'V0002');
ROLLBACK;

\echo
\echo '--- A3. Adhérent déjà en cours d''emprunt : l''adhérent 5 (V0031 en cours) prend V0003'
\echo 'ATTENDU : ERREUR « contrainte unique uq_emprunt_adherent_en_cours »'
BEGIN;
SELECT emprunter(5, 'V0003');
ROLLBACK;

\echo
\echo '--- A4. Vélo hors service (V0038)'
\echo 'ATTENDU : ERREUR « n''est pas disponible (état : hors_service) »'
BEGIN;
SELECT emprunter(1, 'V0038');
ROLLBACK;

\echo
\echo '--- A5. Vélo en maintenance (V0035)'
\echo 'ATTENDU : ERREUR « n''est pas disponible (état : maintenance) »'
BEGIN;
SELECT emprunter(1, 'V0035');
ROLLBACK;

\echo
\echo '--- A6. Batterie insuffisante : V0003 forcé à 19 % (minimum 20 %)'
\echo 'ATTENDU : ERREUR « batterie insuffisante (19 %, minimum 20 %) »'
BEGIN;
UPDATE velo SET niveau_batterie = 19 WHERE reference = 'V0003';
SELECT emprunter(1, 'V0003');
ROLLBACK;

\echo
\echo '--- A7. Batterie à la limite : V0010 est à exactement 20 %'
\echo 'ATTENDU : OK, un id_emprunt'
BEGIN;
SELECT emprunter(1, 'V0010') AS id_emprunt;
ROLLBACK;

\echo
\echo '--- A8. Adhésion expirée : l''adhérent 26 (adhésion il y a 400 jours)'
\echo 'ATTENDU : ERREUR « L''adhésion de l''adhérent 26 a expiré »'
BEGIN;
SELECT emprunter(26, 'V0004');
ROLLBACK;

\echo
\echo '--- A9. Même adhérent après renouvellement de son adhésion'
\echo 'ATTENDU : nouvelle_fin dans un an, puis OK avec un id_emprunt'
BEGIN;
SELECT renouveler_adhesion(26) AS nouvelle_fin;
SELECT emprunter(26, 'V0004') AS id_emprunt;
ROLLBACK;

\echo
\echo '--- A10. Départ d''une station où le vélo n''est pas (V0002 est en station 9, pas 5)'
\echo 'ATTENDU : ERREUR « n''est pas dans la station de départ 5 »'
BEGIN;
INSERT INTO emprunt (id_adherent, reference, id_station_depart) VALUES (1, 'V0002', 5);
ROLLBACK;

\echo
\echo '=========================================================================='
\echo ' B. RESTITUTION  (trigger trg_emprunt_arrivee)'
\echo '=========================================================================='

\echo
\echo '--- B1. V0031 (emprunt en cours depuis la station 1) rendu en station 2'
\echo 'ATTENDU : le vélo redevient disponible en station 2 ; kilométrage 480 -> 481.8 ;'
\echo '          batterie 65 -> 61 % (distance 1.80 lue dans la table distance, 2 % par km)'
BEGIN;
SELECT restituer('V0031', 2) AS id_emprunt;
SELECT reference, etat, id_station, kilometrage, niveau_batterie FROM velo WHERE reference = 'V0031';
ROLLBACK;

\echo
\echo '--- B2. Restitution dans une station pleine (station 19 : 4 bornes, 4 vélos)'
\echo 'ATTENDU : ERREUR « Station 19 pleine (4 bornes) » ; l''emprunt reste en cours'
BEGIN;
SELECT restituer('V0031', 19);
ROLLBACK;

\echo
\echo '=========================================================================='
\echo ' C. CAPACITÉ DES STATIONS  (triggers trg_velo_capacite, trg_station_bornes)'
\echo '=========================================================================='

\echo
\echo '--- C1. Ajouter un vélo dans la station 19, déjà pleine'
\echo 'ATTENDU : ERREUR « Station 19 pleine (4 bornes) »'
BEGIN;
INSERT INTO velo (reference, date_mise_service, etat, niveau_batterie, id_modele, id_station)
VALUES ('V9999', CURRENT_DATE, 'disponible', 80, 1, 19);
ROLLBACK;

\echo
\echo '--- C2. Déplacer un vélo vers la station 19 pleine'
\echo 'ATTENDU : ERREUR « Station 19 pleine (4 bornes) » ; aucun vélo déplacé'
BEGIN;
SELECT deplacer_velos(2, 19, 1);
ROLLBACK;

\echo
\echo '--- C3. Réduire la station 19 à 3 bornes alors qu''elle contient 4 vélos'
\echo 'ATTENDU : ERREUR « Station 19 : 3 bornes, mais plus de vélos présents »'
BEGIN;
UPDATE station SET nb_bornes = 3 WHERE id_station = 19;
ROLLBACK;

\echo
\echo '--- C4. Vélo disponible sans station'
\echo 'ATTENDU : ERREUR « contrainte ck_velo_disponible_station »'
BEGIN;
INSERT INTO velo (reference, date_mise_service, etat, niveau_batterie, id_modele, id_station)
VALUES ('V9999', CURRENT_DATE, 'disponible', 80, 1, NULL);
ROLLBACK;

\echo
\echo '--- C5. Rééquilibrage valide : 2 vélos de la station 9 vers la station 11 (vide)'
\echo 'ATTENDU : deplaces = 2 ; station 9 : 4 -> 2 vélos, station 11 : 0 -> 2 vélos'
BEGIN;
SELECT id_station, COUNT(*) AS avant FROM velo WHERE id_station IN (9, 11) GROUP BY 1 ORDER BY 1;
SELECT deplacer_velos(9, 11, 2) AS deplaces;
SELECT id_station, COUNT(*) AS apres FROM velo WHERE id_station IN (9, 11) GROUP BY 1 ORDER BY 1;
ROLLBACK;

\echo
\echo '=========================================================================='
\echo ' D. MAINTENANCE'
\echo '=========================================================================='

\echo
\echo '--- D1. Mettre en maintenance un vélo en cours d''utilisation (V0031)'
\echo 'ATTENDU : ERREUR « Le vélo V0031 est en cours d''utilisation »'
BEGIN;
SELECT mettre_en_maintenance('V0031', 'Test', 1);
ROLLBACK;

\echo
\echo '--- D2. Maintenance valide de V0014, puis remise en service en station 1'
\echo 'ATTENDU : V0014 en maintenance sans station + intervention du jour, puis de nouveau disponible en station 1'
BEGIN;
SELECT mettre_en_maintenance('V0014', 'Crevaison', 0.5) AS id_intervention;
SELECT reference, etat, id_station FROM velo WHERE reference = 'V0014';
SELECT reference, date_intervention, nature, duree_heures FROM intervention
WHERE reference = 'V0014' ORDER BY id_intervention DESC LIMIT 1;
SELECT terminer_maintenance('V0014', 1);
SELECT reference, etat, id_station FROM velo WHERE reference = 'V0014';
ROLLBACK;

\echo
\echo '--- D3. Remettre en service un vélo qui n''est pas en maintenance (V0001)'
\echo 'ATTENDU : ERREUR « n''est pas en maintenance (état : disponible) »'
BEGIN;
SELECT terminer_maintenance('V0001', 1);
ROLLBACK;

\echo
\echo '--- D4. Remettre en service V0035 dans la station 19 pleine'
\echo 'ATTENDU : ERREUR « Station 19 pleine (4 bornes) » ; V0035 reste en maintenance'
BEGIN;
SELECT terminer_maintenance('V0035', 19);
ROLLBACK;

\echo
\echo '=========================================================================='
\echo ' E. ADHÉSION'
\echo '=========================================================================='

\echo
\echo '--- E1. Renouveler l''adhésion expirée de l''adhérent 27 (Chevalier)'
\echo 'ATTENDU : valide passe de f à t'
BEGIN;
SELECT valide AS avant FROM adhesion('Chevalier', 'Maël');
SELECT renouveler_adhesion(27) AS nouvelle_fin;
SELECT valide AS apres FROM adhesion('Chevalier', 'Maël');
ROLLBACK;

\echo
\echo '--- E2. Résilier l''adhésion de l''adhérent 1, tenter un emprunt, résilier à nouveau, puis renouveler'
\echo 'ATTENDU : date de résiliation ; ERREUR « a été résiliée le ... » ; ERREUR « déjà résiliée » ;'
\echo '          après renouvellement, valide = t et date_resiliation vide'
BEGIN;
SELECT resilier_adhesion(1) AS date_resiliation;
SELECT emprunter(1, 'V0002');
ROLLBACK;
BEGIN;
SELECT resilier_adhesion(1);
SELECT resilier_adhesion(1);
ROLLBACK;
BEGIN;
SELECT resilier_adhesion(1);
SELECT renouveler_adhesion(1) AS nouvelle_fin;
SELECT date_resiliation, valide FROM adhesion('Martin', 'Léa');
ROLLBACK;

\echo
\echo '=========================================================================='
\echo ' F. DISTANCES ENTRE STATIONS  (distance_entre)'
\echo '=========================================================================='

\echo
\echo '--- F1. Paire présente dans la table distance, dans les deux sens'
\echo 'ATTENDU : 1.80 dans les deux sens ; 0.00 pour une même station'
SELECT distance_entre(1, 2) AS d_1_2, distance_entre(2, 1) AS d_2_1, distance_entre(1, 1) AS d_1_1;

\echo
\echo '--- F2. Paires absentes de la table distance (stations éloignées)'
\echo 'ATTENDU : table_distance vide (NULL), estimation_gps renseignée (Haversine +25 %)'
SELECT a.id_station AS station_a, b.id_station AS station_b,
       (SELECT d.distance_km FROM distance d
        WHERE d.station_a = a.id_station AND d.station_b = b.id_station) AS table_distance,
       distance_entre(a.id_station, b.id_station) AS estimation_gps
FROM station a
JOIN station b ON a.id_station < b.id_station
WHERE NOT EXISTS (SELECT 1 FROM distance d WHERE d.station_a = a.id_station AND d.station_b = b.id_station)
ORDER BY a.id_station, b.id_station
LIMIT 3;

\echo
\echo '--- F3. Station inexistante'
\echo 'ATTENDU : NULL'
SELECT distance_entre(1, 9999) AS distance;

\echo
\echo '--- F4. Restitution de V0031 (départ station 1) dans une station sans distance enregistrée'
\echo 'ATTENDU : distance_parcourue non NULL (estimation GPS) au lieu de NULL'
BEGIN;
SELECT restituer('V0031', b.id_station) AS id_emprunt
FROM station b
WHERE b.id_station <> 1
  AND NOT EXISTS (SELECT 1 FROM distance d WHERE d.station_a = 1 AND d.station_b = b.id_station)
  AND (SELECT COUNT(*) FROM velo v WHERE v.id_station = b.id_station) < b.nb_bornes
ORDER BY b.id_station
LIMIT 1;
SELECT id_emprunt, id_station_arrivee, distance_parcourue FROM emprunt
WHERE reference = 'V0031' ORDER BY id_emprunt DESC LIMIT 1;
ROLLBACK;

\echo
\echo '=========================================================================='
\echo ' G. AJOUTS, MODIFICATIONS ET SUPPRESSIONS'
\echo '=========================================================================='

\echo
\echo '--- G1. Inscrire un adhérent puis le supprimer (aucun historique)'
\echo 'ATTENDU : un id_adherent, puis « supprimé »'
BEGIN;
SELECT ajouter_adherent('Test', 'Alice', '1 rue du Test', 'alice.test@example.org', '0600000000', 'Talence') AS id_adherent;
SELECT supprimer_adherent(id_adherent) AS resultat FROM adherent WHERE email = 'alice.test@example.org';
ROLLBACK;

\echo
\echo '--- G2. Inscrire un adhérent dans une commune inconnue'
\echo 'ATTENDU : ERREUR « Commune Atlantis inconnue »'
BEGIN;
SELECT ajouter_adherent('Test', 'Bob', '1 rue du Test', 'bob.test@example.org', '0600000001', 'Atlantis');
ROLLBACK;

\echo
\echo '--- G3. Supprimer un adhérent ayant un historique (et aucun emprunt en cours)'
\echo 'ATTENDU : « anonymisé » ; nom/prénom/email anonymisés, emprunts conservés'
BEGIN;
SELECT supprimer_adherent(t.id_adherent) AS resultat, t.id_adherent
FROM (SELECT DISTINCT e.id_adherent FROM emprunt e
      WHERE e.id_adherent NOT IN (SELECT id_adherent FROM emprunt WHERE date_heure_arrivee IS NULL)
      ORDER BY e.id_adherent LIMIT 1) t;
SELECT a.id_adherent, a.nom, a.prenom, a.email,
       (SELECT COUNT(*) FROM emprunt e WHERE e.id_adherent = a.id_adherent) AS nb_emprunts
FROM adherent a WHERE a.nom = 'Anonyme' ORDER BY a.id_adherent LIMIT 1;
ROLLBACK;

\echo
\echo '--- G4. Supprimer l''adhérent 5 (emprunt en cours avec V0031)'
\echo 'ATTENDU : ERREUR « L''adhérent 5 a un emprunt en cours »'
BEGIN;
SELECT supprimer_adherent(5);
ROLLBACK;

\echo
\echo '--- G5. Créer une station et un vélo, puis les supprimer (aucun historique)'
\echo 'ATTENDU : station et vélo créés ; vélo « supprimé » ; station supprimée (0 ligne ensuite)'
BEGIN;
SELECT ajouter_station('Station test', '1 rue du Test', 44.80, -0.60, 3, 'Talence') AS id_st \gset
SELECT ajouter_velo('V9998', 1, :id_st, 90) AS reference;
SELECT s.id_station, s.nom_station, s.nb_bornes, COUNT(v.reference) AS nb_velos
FROM station s LEFT JOIN velo v ON v.id_station = s.id_station
WHERE s.id_station = :id_st GROUP BY s.id_station;
SELECT supprimer_velo('V9998') AS resultat;
SELECT supprimer_station(:id_st);
SELECT COUNT(*) AS station_restante FROM station WHERE id_station = :id_st;
ROLLBACK;

\echo
\echo '--- G6. Ajouter un vélo dans la station 19 pleine'
\echo 'ATTENDU : ERREUR « Station 19 pleine (4 bornes) »'
BEGIN;
SELECT ajouter_velo('V9998', 1, 19);
ROLLBACK;

\echo
\echo '--- G7. Supprimer la station 19 (vélos présents)'
\echo 'ATTENDU : ERREUR « La station 19 contient encore des vélos »'
BEGIN;
SELECT supprimer_station(19);
ROLLBACK;

\echo
\echo '--- G8. Supprimer un vélo en cours d''utilisation (V0031) puis un vélo avec historique (V0014)'
\echo 'ATTENDU : ERREUR « est en cours d''utilisation » ; puis « retiré » (hors_service, sans station)'
BEGIN;
SELECT supprimer_velo('V0031');
ROLLBACK;
BEGIN;
SELECT supprimer_velo('V0014') AS resultat;
SELECT reference, etat, id_station FROM velo WHERE reference = 'V0014';
ROLLBACK;

\echo
\echo '--- G9. Mettre V0001 hors service puis le remettre en service dans sa station'
\echo 'ATTENDU : hors_service sans station, puis disponible dans sa station d''origine'
BEGIN;
SELECT id_station AS st FROM velo WHERE reference = 'V0001' \gset
SELECT mettre_hors_service('V0001');
SELECT reference, etat, id_station FROM velo WHERE reference = 'V0001';
SELECT remettre_en_service('V0001', :st);
SELECT reference, etat, id_station FROM velo WHERE reference = 'V0001';
ROLLBACK;

\echo
\echo '--- G10. Mettre hors service un vélo en cours d''utilisation, remettre en service un vélo qui ne l''est pas'
\echo 'ATTENDU : ERREUR « est en cours d''utilisation » ; ERREUR « n''est pas hors service (état : disponible) »'
BEGIN;
SELECT mettre_hors_service('V0031');
ROLLBACK;
BEGIN;
SELECT remettre_en_service('V0001', 1);
ROLLBACK;

\echo
\echo '--- G11. Batterie : 95 % valide, 120 % refusé'
\echo 'ATTENDU : 95 ; ERREUR « contrainte ck_velo_batterie »'
BEGIN;
SELECT modifier_batterie('V0003', 95) AS niveau;
ROLLBACK;
BEGIN;
SELECT modifier_batterie('V0003', 120);
ROLLBACK;

\echo
\echo '--- G12. Modifier le téléphone d''un adhérent (l''email est inchangé)'
\echo 'ATTENDU : telephone = 0611223344, email identique à avant'
BEGIN;
SELECT email FROM adherent WHERE id_adherent = 1;
SELECT modifier_adherent(1, p_telephone := '0611223344');
SELECT email, telephone FROM adherent WHERE id_adherent = 1;
ROLLBACK;

\echo
\echo '--- G13. Capacité d''une station : réduire la station 19 (4 vélos) à 3, agrandir la station 11 à 10'
\echo 'ATTENDU : ERREUR « Station 19 : 3 bornes, mais plus de vélos présents » ; puis 10'
BEGIN;
SELECT modifier_capacite(19, 3);
ROLLBACK;
BEGIN;
SELECT modifier_capacite(11, 10) AS nb_bornes;
ROLLBACK;

\echo
\echo '=========================================================================='
\echo ' H. FONCTIONS DE CONSULTATION ET DE STATISTIQUES (aperçu, 5 lignes max)'
\echo '=========================================================================='

\echo
\echo '--- H1. stations_commune(''Talence'')'
SELECT * FROM stations_commune('Talence');
\echo '--- H2. velos_station : première station de la table'
SELECT * FROM velos_station((SELECT MIN(nom_station) FROM station)) LIMIT 5;
\echo '--- H3. stations_velos_charges() : au moins 2 vélos à plus de 50 %'
SELECT * FROM stations_velos_charges() LIMIT 5;
\echo '--- H4. velos_en_cours()'
SELECT * FROM velos_en_cours() LIMIT 5;
\echo '--- H5. adherents_multi_velos_jour()'
SELECT * FROM adherents_multi_velos_jour() LIMIT 5;
\echo '--- H6. velos_jamais_empruntes()'
SELECT * FROM velos_jamais_empruntes() LIMIT 5;
\echo '--- H7. velos_en_maintenance()'
SELECT * FROM velos_en_maintenance() LIMIT 5;
\echo '--- H8. velos_empruntables()'
SELECT * FROM velos_empruntables() LIMIT 5;
\echo '--- H9. durees_trajets()'
SELECT * FROM durees_trajets() LIMIT 5;
\echo '--- H10. nb_total_emprunts()'
SELECT * FROM nb_total_emprunts() ORDER BY emprunts_total DESC LIMIT 5;
\echo '--- H11. distances_semaine(aujourd''hui - 7 jours)'
SELECT * FROM distances_semaine(CURRENT_DATE - 7) LIMIT 5;
\echo '--- H12. utilisation_velos() : au moins 10 trajets sur 30 jours'
SELECT reference, nb_trajets FROM utilisation_velos() LIMIT 5;
\echo '--- H13. frequentation_stations(mois courant)'
SELECT * FROM frequentation_stations(CAST(EXTRACT(MONTH FROM CURRENT_DATE) AS INTEGER)) LIMIT 5;
\echo '--- H14. stats_maintenance()'
SELECT * FROM stats_maintenance() LIMIT 5;
\echo '--- H15. classement_stations()'
SELECT * FROM classement_stations() LIMIT 9;

\echo
\echo 'Fin de la démonstration : la base n''a pas été modifiée.'
