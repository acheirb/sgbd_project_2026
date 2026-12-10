<?php
require 'connexion.php';

$stations = rechercher($pdo, "SELECT id_station, nom_station, adresse_station, nb_bornes
                              FROM station
                              ORDER BY nom_station");
$tronque = limiter($stations);

$titre  = 'Liste des stations';
$espace = null;
require 'entete.php';
?>

<?php champ_recherche(); ?>

<?php if (count($stations) == 0) { ?>
    <p>Aucun résultat.</p>
<?php } else { ?>
<table>
    <tr>
        <th>id</th>
        <th>Nom</th>
        <th>Adresse</th>
        <th>Nombre de bornes</th>
    </tr>

    <?php foreach ($stations as $station) { ?>
        <tr>
            <td><?php echo h($station['id_station']); ?></td>
            <td><?php echo h($station['nom_station']); ?></td>
            <td><?php echo h($station['adresse_station']); ?></td>
            <td><?php echo h($station['nb_bornes']); ?></td>
        </tr>
    <?php } ?>

</table>
<?php } ?>
<?php if ($tronque) { note_limite(); } ?>

<?php require 'pied.php'; ?>
