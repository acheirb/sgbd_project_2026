<?php
require 'connexion.php';

$stations = $pdo->query("SELECT nom_station FROM station ORDER BY nom_station")->fetchAll();

$station_choisie = null;
$velos = [];

if (isset($_GET['station'])) {
    $station_choisie = $_GET['station'];

    $requete = $pdo->prepare("SELECT * FROM velos_station(?)");
    $requete->execute([$station_choisie]);
    $velos = $requete->fetchAll();
}

$titre  = 'Vélos disponibles dans une station';
$espace = null;
require 'entete.php';
?>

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
