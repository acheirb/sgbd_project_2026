<?php
require 'connexion.php';

if (!isset($_SESSION['id_adherent'])) {
    header('Location: index.php');
    exit;
}

// La station choisie dans le menu déroulant (emprunter.php?station=Campus), ou null
$station_choisie = $_GET['station'] ?? null;

// Emprunt : chaque vélo de la liste a son petit formulaire POST avec sa référence.
// Si un trigger refuse (batterie, adhésion expirée...), on affiche son message.
try {
    if (isset($_POST['reference'])) {
        $requete = $pdo->prepare("SELECT emprunter(?, ?)");
        $requete->execute([$_SESSION['id_adherent'], $_POST['reference']]);
        retour("Bon trajet ! Vous avez emprunté le vélo " . $_POST['reference'] . ".");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

$stations = $pdo->query("SELECT nom_station FROM station ORDER BY nom_station")->fetchAll();

// Les vélos disponibles de la station (fonction velos_station de consult.sql)
$velos = [];
if ($station_choisie !== null) {
    $requete = $pdo->prepare("SELECT * FROM velos_station(?)");
    $requete->execute([$station_choisie]);
    $velos = $requete->fetchAll();
}

$titre  = 'Emprunter un vélo';
$espace = 'adherent';
require 'entete.php';
?>

<form method="get" action="emprunter.php">
    Station :
    <select name="station">
        <?php foreach ($stations as $s) { ?>
            <option <?php if ($s['nom_station'] == $station_choisie) { echo 'selected'; } ?>>
                <?php echo h($s['nom_station']); ?>
            </option>
        <?php } ?>
    </select>
    <button>Voir les vélos</button>
</form>

<?php if ($station_choisie !== null) { ?>

    <h2>Vélos disponibles à <?php echo h($station_choisie); ?></h2>

    <?php if (count($velos) == 0) { ?>
        <p>Aucun vélo disponible dans cette station.</p>
    <?php } else { ?>
        <table>
            <tr>
                <th>Vélo</th>
                <th>Batterie</th>
                <th></th>
            </tr>
            <?php foreach ($velos as $v) { ?>
                <tr>
                    <td><?php echo h($v['reference']); ?></td>
                    <td>
                        <!-- <meter> : une jauge HTML, rouge sous 20 %, verte au-dessus de 50 % -->
                        <meter min="0" max="100" low="20" high="50" optimum="100"
                               value="<?php echo h($v['niveau_batterie']); ?>"></meter>
                        <?php echo h($v['niveau_batterie']); ?> %
                    </td>
                    <td>
                        <!-- urlencode : le nom de la station peut contenir des espaces -->
                        <form method="post" action="emprunter.php?station=<?php echo h(urlencode($station_choisie)); ?>">
                            <input type="hidden" name="reference" value="<?php echo h($v['reference']); ?>">
                            <button>Emprunter</button>
                        </form>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

<?php } ?>

<?php require 'pied.php'; ?>
