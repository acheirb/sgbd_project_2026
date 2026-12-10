<?php
// 1) On se connecte à la base (cela crée la variable $pdo)
require 'connexion.php';

// 2) On envoie une requête SQL et on récupère toutes les lignes du résultat
$resultat = $pdo->query("SELECT id_station, nom_station, adresse_station, nb_bornes
                         FROM station
                         ORDER BY nom_station");
$stations = $resultat->fetchAll();

$titre  = 'Liste des stations';
$espace = null;
require 'entete.php';
?>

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

<?php require 'pied.php'; ?>
