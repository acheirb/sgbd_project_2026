<?php
require 'connexion.php';

if (!isset($_SESSION['id_adherent'])) {
    header('Location: index.php');
    exit;
}

$station_choisie = $_GET['station'] ?? null;

// Les règles d'emprunt (disponibilité, batterie, validité de l'adhésion) sont vérifiées
// par le trigger trg_emprunt_depart ; un refus est affiché via erreur().
try {
    if (isset($_POST['reference'])) {
        $requete = $pdo->prepare("SELECT emprunter(?, ?)");
        $requete->execute([$_SESSION['id_adherent'], $_POST['reference']]);
        retour("Bon trajet ! Vous avez emprunté le vélo " . $_POST['reference'] . ".");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

// Conditions vérifiées avant d'afficher la liste, pour ne pas proposer un emprunt
// que le trigger refuserait ensuite.
$requete = $pdo->prepare("SELECT reference FROM emprunt WHERE id_adherent = ? AND date_heure_arrivee IS NULL");
$requete->execute([$_SESSION['id_adherent']]);
$emprunt_en_cours = $requete->fetchColumn();

$requete = $pdo->prepare("SELECT adhesion_valide(?)");
$requete->execute([$_SESSION['id_adherent']]);
$adhesion_valide = $requete->fetchColumn();

// Vélos dont la batterie atteint le seuil (règle définie en SQL : velos_empruntables)
$empruntables = array_column($pdo->query("SELECT reference FROM velos_empruntables()")->fetchAll(), 'reference');

$stations = $pdo->query("SELECT nom_station FROM station ORDER BY nom_station")->fetchAll();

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

<?php if ($emprunt_en_cours !== false) { ?>
    <p class="message erreur">Vous avez déjà le vélo <?php echo h($emprunt_en_cours); ?> :
    rendez-le avant d'en emprunter un autre.</p>
<?php } elseif (!$adhesion_valide) { ?>
    <p class="message erreur">Votre adhésion n'est pas valide (expirée ou résiliée) :
    vous ne pouvez pas emprunter de vélo.</p>
<?php } else { ?>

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
                        <meter min="0" max="100" low="20" high="50" optimum="100"
                               value="<?php echo h($v['niveau_batterie']); ?>"></meter>
                        <?php echo h($v['niveau_batterie']); ?> %
                    </td>
                    <td>
                        <?php if (in_array($v['reference'], $empruntables)) { ?>
                            <form method="post" action="emprunter.php?station=<?php echo h(urlencode($station_choisie)); ?>">
                                <input type="hidden" name="reference" value="<?php echo h($v['reference']); ?>">
                                <button>Emprunter</button>
                            </form>
                        <?php } else { ?>
                            <button disabled>Batterie insuffisante</button>
                        <?php } ?>
                    </td>
                </tr>
            <?php } ?>
        </table>
    <?php } ?>

<?php } ?>

<?php } ?>

<?php require 'pied.php'; ?>
