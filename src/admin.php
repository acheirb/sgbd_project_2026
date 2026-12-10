<?php
require 'connexion.php';

// Indicateurs du tableau de bord (une ligne par requête).
$velos = $pdo->query("
    SELECT COUNT(*) FILTER (WHERE etat = 'disponible')     AS disponibles,
           COUNT(*) FILTER (WHERE etat = 'en_utilisation') AS en_utilisation,
           COUNT(*) FILTER (WHERE etat = 'maintenance')    AS maintenance
    FROM velo")->fetch();

$adherents = $pdo->query("
    SELECT COUNT(*) AS total,
           COUNT(*) FILTER (WHERE NOT adhesion_valide(id_adherent)) AS non_valides
    FROM adherent")->fetch();

$titre  = 'Administration';
$espace = 'admin';
require 'entete.php';
?>

<div class="cartes">
    <div class="carte chiffre">
        <div class="nombre"><?php echo h($velos['disponibles']); ?></div>
        vélos disponibles
    </div>
    <div class="carte chiffre">
        <div class="nombre"><?php echo h($velos['en_utilisation']); ?></div>
        vélos en cours d'utilisation
    </div>
    <div class="carte chiffre">
        <div class="nombre"><?php echo h($velos['maintenance']); ?></div>
        vélos en maintenance
    </div>
    <div class="carte chiffre">
        <div class="nombre"><?php echo h($adherents['non_valides']); ?> / <?php echo h($adherents['total']); ?></div>
        adhésions expirées ou résiliées
    </div>
</div>

<div class="cartes">
    <div class="carte">
        <h2>Consulter</h2>
        <ul>
            <li><a href="consultations.php">Consultations</a></li>
            <li><a href="statistiques.php">Statistiques</a></li>
            <li><a href="stations.php">Liste des stations</a></li>
            <li><a href="velos_station.php">Vélos disponibles dans une station</a></li>
            <li><a href="stations_commune.php">Stations d'une commune</a></li>
        </ul>
    </div>

    <div class="carte">
        <h2>Gérer</h2>
        <ul>
            <li><a href="maintenance.php">Maintenance des vélos</a></li>
            <li><a href="adhesions.php">Renouveler une adhésion</a></li>
            <li><a href="deplacer.php">Déplacer des vélos entre stations</a></li>
            <li><a href="gestion.php">Ajouts, modifications et suppressions</a></li>
        </ul>
    </div>
</div>

<?php require 'pied.php'; ?>
