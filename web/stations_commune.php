<?php
require 'connexion.php';

$commune = null;
$stations = [];

if (isset($_GET['commune'])) {
    $commune = $_GET['commune'];

    // Recherche partielle insensible à la casse (ILIKE) ; une chaîne vide renvoie tout.
    $requete = $pdo->prepare("SELECT * FROM stations_commune(?)");
    $requete->execute([$commune]);
    $stations = $requete->fetchAll();
}

// Suggestions limitées aux communes possédant au moins une station.
$communes = $pdo->query("SELECT DISTINCT c.nom_commune
                         FROM commune c JOIN station s ON s.id_commune = c.id_commune
                         ORDER BY c.nom_commune")->fetchAll();

$titre  = 'Stations d\'une commune';
$espace = null;
require 'entete.php';
?>

<form method="get" action="stations_commune.php">
    Commune : <input type="text" name="commune" list="communes" value="<?php echo h($commune); ?>">
    <button>Rechercher</button>

    <datalist id="communes">
        <?php foreach ($communes as $c) { ?>
            <option value="<?php echo h($c['nom_commune']); ?>">
        <?php } ?>
    </datalist>
</form>

<?php if ($commune !== null) { ?>

    <?php if (count($stations) == 0) { ?>
        <p>Aucune station trouvée pour « <?php echo h($commune); ?> ».</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Commune</th>
                <th>Station</th>
                <th>Bornes</th>
                <th>Vélos</th>
                <th>Places libres</th>
            </tr>
            <?php foreach ($stations as $s) { ?>
                <tr>
                    <td><?php echo h($s['commune']); ?></td>
                    <td><?php echo h($s['station']); ?></td>
                    <td><?php echo h($s['nb_bornes']); ?></td>
                    <td><?php echo h($s['nb_velos']); ?></td>
                    <td><?php echo h($s['places_libres']); ?></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

<?php } ?>

<?php require 'pied.php'; ?>
