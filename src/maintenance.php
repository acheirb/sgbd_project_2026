<?php
require 'connexion.php';

$station_choisie = $_GET['station'] ?? null;

// Un refus (vélo en cours d'utilisation, station pleine) est affiché via erreur().
try {
    if (isset($_POST['mettre'])) {
        $requete = $pdo->prepare("SELECT mettre_en_maintenance(?, ?, ?)");
        $requete->execute([$_POST['reference'], $_POST['nature'], $_POST['duree']]);
        retour("Vélo " . $_POST['reference'] . " mis en maintenance (intervention n° "
               . $requete->fetchColumn() . ").");
    }
    if (isset($_POST['terminer'])) {
        $requete = $pdo->prepare("SELECT terminer_maintenance(?, ?)");
        $requete->execute([$_POST['reference'], $_POST['station']]);
        retour("Vélo " . $_POST['reference'] . " remis en service.");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

$en_maintenance = $pdo->query("SELECT * FROM velos_en_maintenance()")->fetchAll();

$stations = $pdo->query("SELECT id_station, nom_station FROM station ORDER BY nom_station")->fetchAll();

// Seuls les vélos disponibles sont rattachés à une station.
$velos = [];
if ($station_choisie !== null) {
    $requete = $pdo->prepare("SELECT reference, etat, niveau_batterie FROM velo
                              WHERE id_station = ? ORDER BY reference");
    $requete->execute([$station_choisie]);
    $velos = $requete->fetchAll();
}

$titre  = 'Maintenance';
$espace = 'admin';
require 'entete.php';
?>

<h2>Vélos en maintenance</h2>
<?php if (count($en_maintenance) == 0) { ?>
    <p>Aucun vélo en maintenance.</p>
<?php } else { ?>
    <table>
        <tr>
            <th>Vélo</th>
            <th>Dernière intervention</th>
            <th>Nature</th>
            <th>Durée (h)</th>
            <th>Remettre en service dans la station</th>
        </tr>
        <?php foreach ($en_maintenance as $v) { ?>
            <tr>
                <td><?php echo h($v['reference']); ?></td>
                <td><?php echo h($v['date_intervention']); ?></td>
                <td><?php echo h($v['nature']); ?></td>
                <td><?php echo h($v['duree_heures']); ?></td>
                <td>
                    <form method="post" action="maintenance.php">
                        <input type="hidden" name="reference" value="<?php echo h($v['reference']); ?>">
                        <select name="station">
                            <?php foreach ($stations as $s) { ?>
                                <option value="<?php echo h($s['id_station']); ?>"><?php echo h($s['nom_station']); ?></option>
                            <?php } ?>
                        </select>
                        <button name="terminer">Remettre en service</button>
                    </form>
                </td>
            </tr>
        <?php } ?>
    </table>
<?php } ?>

<h2>Mettre un vélo en maintenance</h2>

<!-- Sélection en deux temps : la station (GET), puis le vélo (POST). -->
<form method="get" action="maintenance.php">
    Station :
    <select name="station">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo h($s['id_station']); ?>"
                <?php if ($s['id_station'] == $station_choisie) { echo 'selected'; } ?>>
                <?php echo h($s['nom_station']); ?>
            </option>
        <?php } ?>
    </select>
    <button>Voir les vélos</button>
</form>

<?php if ($station_choisie !== null) { ?>
    <?php if (count($velos) == 0) { ?>
        <p>Aucun vélo garé dans cette station.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Vélo</th>
                <th>État</th>
                <th>Batterie</th>
                <th>Intervention</th>
            </tr>
            <?php foreach ($velos as $v) { ?>
                <tr>
                    <td><?php echo h($v['reference']); ?></td>
                    <td><span class="badge <?php echo h($v['etat']); ?>"><?php echo h($v['etat']); ?></span></td>
                    <td><?php echo h($v['niveau_batterie']); ?> %</td>
                    <td>
                        <form method="post" action="maintenance.php?station=<?php echo h($station_choisie); ?>">
                            <input type="hidden" name="reference" value="<?php echo h($v['reference']); ?>">
                            <input type="text" name="nature" placeholder="Nature" required>
                            <input type="number" name="duree" placeholder="Durée (h)" step="0.5" min="0" required>
                            <button name="mettre">Mettre en maintenance</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>
<?php } ?>

<?php require 'pied.php'; ?>
