<?php
require 'connexion.php';

// Les fonctions de sql/consult.sql qui n'ont pas de paramètre :
// pas de formulaire, donc un simple query() suffit.
$stations_chargees = $pdo->query("SELECT * FROM stations_velos_charges()")->fetchAll();
$en_utilisation    = $pdo->query("SELECT * FROM velos_en_cours()")->fetchAll();
$deux_velos        = $pdo->query("SELECT * FROM adherents_multi_velos_jour()")->fetchAll();
$jamais            = $pdo->query("SELECT * FROM velos_jamais_empruntes()")->fetchAll();
$maintenance       = $pdo->query("SELECT * FROM velos_en_maintenance()")->fetchAll();

$titre  = 'Consultations';
$espace = 'admin';
require 'entete.php';
?>

<!-- Sommaire : chaque lien "#s1" fait défiler jusqu'au titre qui a id="s1" -->
<ul class="sommaire">
    <li><a href="#s1">Stations avec au moins 2 vélos disponibles chargés à plus de 50 %</a></li>
    <li><a href="#s2">Vélos en cours d'utilisation</a></li>
    <li><a href="#s3">Adhérents ayant emprunté 2 vélos différents le même jour</a></li>
    <li><a href="#s4">Vélos jamais empruntés</a></li>
    <li><a href="#s5">Vélos en maintenance et leur dernière intervention</a></li>
</ul>

<h2 id="s1">Stations avec au moins 2 vélos disponibles chargés à plus de 50 %</h2>
<?php tableau($stations_chargees); ?>

<h2 id="s2">Vélos en cours d'utilisation</h2>
<?php tableau($en_utilisation); ?>

<h2 id="s3">Adhérents ayant emprunté 2 vélos différents le même jour</h2>
<?php tableau($deux_velos); ?>

<h2 id="s4">Vélos jamais empruntés</h2>
<?php tableau($jamais); ?>

<h2 id="s5">Vélos en maintenance et leur dernière intervention</h2>
<?php tableau($maintenance); ?>

<?php require 'pied.php'; ?>
