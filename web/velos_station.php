<?php
require 'connexion.php';

// 1) La liste des stations, pour remplir le menu déroulant du formulaire
$stations = $pdo->query("SELECT nom_station FROM station ORDER BY nom_station")->fetchAll();

// 2) Une station a-t-elle été choisie ?
//    Au premier affichage de la page, l'URL est juste "velos_station.php" : $_GET est vide.
//    Après un clic sur "Afficher", l'URL devient "velos_station.php?station=Campus".
$station_choisie = null;
$velos = [];

if (isset($_GET['station'])) {
    $station_choisie = $_GET['station'];

    // On appelle la fonction velos_station(...) de sql/consult.sql.
    // Le ? sera remplacé par la valeur donnée à execute() : jamais de valeur collée dans la requête.
    $requete = $pdo->prepare("SELECT * FROM velos_station(?)");
    $requete->execute([$station_choisie]);
    $velos = $requete->fetchAll();
}

$titre  = 'Vélos disponibles dans une station';
$espace = null;
require 'entete.php';
?>

<!-- Le formulaire : au clic, le navigateur ouvre velos_station.php?station=... -->
<form method="get" action="velos_station.php">
    <select name="station">
        <?php foreach ($stations as $s) { ?>
            <option <?php if ($s['nom_station'] == $station_choisie) { echo 'selected'; } ?>>
                <?php echo h($s['nom_station']); ?>
            </option>
        <?php } ?>
    </select>
    <button>Afficher</button>
</form>

<?php if ($station_choisie != null) { ?>

    <h2>Station <?php echo h($station_choisie); ?></h2>

    <?php if (count($velos) == 0) { ?>
        <p>Aucun vélo disponible dans cette station.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Référence</th>
                <th>Batterie (%)</th>
            </tr>
            <?php foreach ($velos as $velo) { ?>
                <tr>
                    <td><?php echo h($velo['reference']); ?></td>
                    <td><?php echo h($velo['niveau_batterie']); ?></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

<?php } ?>

<?php require 'pied.php'; ?>
