<?php
require 'connexion.php';

$titre  = 'Administration';
$espace = 'admin';
require 'entete.php';
?>

<div class="cartes">
    <div class="carte">
        <h2>Consulter</h2>
        <ul>
            <li><a href="consultations.php">Consultations</a> (vélos en cours d'utilisation, en maintenance...)</li>
            <li><a href="stations.php">Liste des stations</a></li>
            <li><a href="velos_station.php">Vélos disponibles dans une station</a></li>
            <li><a href="stations_commune.php">Stations d'une commune</a></li>
        </ul>
    </div>

    <div class="carte">
        <h2>Statistiques</h2>
        <ul>
            <li><a href="statistiques.php">Emprunts, distances, fréquentation, maintenance...</a></li>
        </ul>
    </div>

    <div class="carte">
        <h2>Gérer</h2>
        <ul>
            <li><a href="gestion.php">Maintenance, renouvellement d'adhésion, déplacement de vélos</a></li>
        </ul>
    </div>
</div>

<?php require 'pied.php'; ?>
