<?php
require 'connexion.php';

// Les requêtes de sql/consult.sql qui n'ont pas de paramètre :
// pas de formulaire, donc un simple query() suffit.

$stations_chargees = $pdo->query("
    SELECT s.nom_station, COUNT(*) AS nb_velos
    FROM station s
    JOIN velo v ON v.id_station = s.id_station
    WHERE v.etat = 'disponible' AND v.niveau_batterie > 50
    GROUP BY s.id_station, s.nom_station
    HAVING COUNT(*) >= 2")->fetchAll();

$en_utilisation = $pdo->query("
    SELECT e.reference, s.nom_station AS station_depart, e.date_heure_depart
    FROM emprunt e
    JOIN station s ON s.id_station = e.id_station_depart
    WHERE e.date_heure_arrivee IS NULL")->fetchAll();

$deux_velos = $pdo->query("
    SELECT a.nom, a.prenom, CAST(e.date_heure_depart AS DATE) AS jour
    FROM adherent a
    JOIN emprunt e ON e.id_adherent = a.id_adherent
    GROUP BY a.id_adherent, a.nom, a.prenom, CAST(e.date_heure_depart AS DATE)
    HAVING COUNT(DISTINCT e.reference) >= 2")->fetchAll();

$jamais = $pdo->query("
    SELECT v.reference FROM velo v
    WHERE v.reference NOT IN (SELECT reference FROM emprunt)")->fetchAll();

$maintenance = $pdo->query("
    SELECT v.reference, i.date_intervention, i.nature, i.duree_heures
    FROM velo v
    LEFT JOIN intervention i ON i.reference = v.reference
     AND i.date_intervention = (SELECT MAX(date_intervention)
                                FROM intervention WHERE reference = v.reference)
    WHERE v.etat = 'maintenance'")->fetchAll();

$titre  = 'Consultations';
$espace = 'admin';
require 'entete.php';
?>

<h2>Stations avec au moins 2 vélos disponibles chargés à plus de 50 %</h2>
<?php tableau($stations_chargees); ?>

<h2>Vélos en cours d'utilisation</h2>
<?php tableau($en_utilisation); ?>

<h2>Adhérents ayant emprunté 2 vélos différents le même jour</h2>
<?php tableau($deux_velos); ?>

<h2>Vélos jamais empruntés</h2>
<?php tableau($jamais); ?>

<h2>Vélos en maintenance et leur dernière intervention</h2>
<?php tableau($maintenance); ?>

<?php require 'pied.php'; ?>
