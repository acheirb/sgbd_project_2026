<?php
require 'connexion.php';

// Même schéma que velos_station.php, mais avec un champ texte au lieu d'une liste.
// URL après un clic sur "Rechercher" : stations_commune.php?commune=bor
$commune = null;
$stations = [];

if (isset($_GET['commune'])) {
    $commune = $_GET['commune'];

    // Fonction stations_commune(...) de sql/consult.sql.
    // Elle cherche avec ILIKE '%...%' : "bor" trouve "Bordeaux", et un champ vide trouve tout.
    $requete = $pdo->prepare("SELECT * FROM stations_commune(?)");
    $requete->execute([$commune]);
    $stations = $requete->fetchAll();
}

$titre  = 'Stations d\'une commune';
$espace = null;
require 'entete.php';
?>

<!-- value="..." remet dans le champ le texte tapé, pour qu'il ne soit pas vidé après la recherche -->
<form method="get" action="stations_commune.php">
    Commune : <input type="text" name="commune" value="<?php echo $commune; ?>">
    <button>Rechercher</button>
</form>

<?php if ($commune !== null) { ?>

    <?php if (count($stations) == 0) { ?>
        <p>Aucune station trouvée pour « <?php echo $commune; ?> ».</p>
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
                    <td><?php echo $s['commune']; ?></td>
                    <td><?php echo $s['station']; ?></td>
                    <td><?php echo $s['nb_bornes']; ?></td>
                    <td><?php echo $s['nb_velos']; ?></td>
                    <td><?php echo $s['places_libres']; ?></td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

<?php } ?>

<?php require 'pied.php'; ?>
