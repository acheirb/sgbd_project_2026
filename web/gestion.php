<?php
require 'connexion.php';

// 1) Les actions : chaque formulaire a un bouton avec un nom différent,
//    c'est ce qui permet de savoir lequel a été envoyé.
//    Si une fonction ou un trigger refuse, on affiche son message.
try {
    if (isset($_POST['maintenance'])) {
        $requete = $pdo->prepare("SELECT mettre_en_maintenance(?, ?, ?)");
        $requete->execute([$_POST['reference'], $_POST['nature'], $_POST['duree']]);
        $message = "Vélo " . $_POST['reference'] . " mis en maintenance (intervention n° "
                 . $requete->fetchColumn() . ").";
    }
    if (isset($_POST['fin_maintenance'])) {
        $requete = $pdo->prepare("SELECT terminer_maintenance(?, ?)");
        $requete->execute([$_POST['reference'], $_POST['station']]);
        $message = "Vélo " . $_POST['reference'] . " remis en service.";
    }
    if (isset($_POST['renouveler'])) {
        $requete = $pdo->prepare("SELECT renouveler_adhesion(?)");
        $requete->execute([$_POST['id_adherent']]);
        $message = "Adhésion renouvelée jusqu'au " . $requete->fetchColumn() . ".";
    }
    if (isset($_POST['deplacer'])) {
        $requete = $pdo->prepare("SELECT deplacer_velos(?, ?, ?)");
        $requete->execute([$_POST['depart'], $_POST['arrivee'], $_POST['nb']]);
        $message = $requete->fetchColumn() . " vélo(s) déplacé(s).";
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

// 2) Les listes pour remplir les menus déroulants (lues APRÈS les actions)
$velos = $pdo->query("SELECT reference, etat FROM velo
                      WHERE etat <> 'maintenance' ORDER BY reference")->fetchAll();
$velos_maintenance = $pdo->query("SELECT reference FROM velo
                                  WHERE etat = 'maintenance' ORDER BY reference")->fetchAll();
$stations = $pdo->query("SELECT id_station, nom_station FROM station ORDER BY nom_station")->fetchAll();
$adherents = $pdo->query("SELECT id_adherent, nom, prenom,
                                 CAST(date_adhesion + INTERVAL '1 year' AS DATE) AS fin
                          FROM adherent ORDER BY nom, prenom")->fetchAll();

$titre  = 'Gestion';
$espace = 'admin';
require 'entete.php';
?>

<h2>Mettre un vélo en maintenance</h2>
<form method="post" action="gestion.php">
    Vélo :
    <select name="reference">
        <?php foreach ($velos as $v) { ?>
            <option value="<?php echo $v['reference']; ?>">
                <?php echo $v['reference'] . ' (' . $v['etat'] . ')'; ?>
            </option>
        <?php } ?>
    </select>
    Nature : <input type="text" name="nature" required>
    Durée (heures) : <input type="number" name="duree" step="0.5" min="0" required>
    <button name="maintenance">Valider</button>
</form>

<h2>Terminer une maintenance</h2>
<?php if (count($velos_maintenance) == 0) { ?>
    <p>Aucun vélo en maintenance.</p>
<?php } else { ?>
    <form method="post" action="gestion.php">
        Vélo :
        <select name="reference">
            <?php foreach ($velos_maintenance as $v) { ?>
                <option><?php echo $v['reference']; ?></option>
            <?php } ?>
        </select>
        Station où le garer :
        <select name="station">
            <?php foreach ($stations as $s) { ?>
                <option value="<?php echo $s['id_station']; ?>"><?php echo $s['nom_station']; ?></option>
            <?php } ?>
        </select>
        <button name="fin_maintenance">Valider</button>
    </form>
<?php } ?>

<h2>Renouveler une adhésion</h2>
<form method="post" action="gestion.php">
    <select name="id_adherent">
        <?php foreach ($adherents as $a) { ?>
            <option value="<?php echo $a['id_adherent']; ?>">
                <?php echo $a['nom'] . ' ' . $a['prenom'] . ' (fin : ' . $a['fin'] . ')'; ?>
            </option>
        <?php } ?>
    </select>
    <button name="renouveler">Renouveler</button>
</form>

<h2>Déplacer des vélos d'une station à une autre</h2>
<form method="post" action="gestion.php">
    De :
    <select name="depart">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo $s['id_station']; ?>"><?php echo $s['nom_station']; ?></option>
        <?php } ?>
    </select>
    vers :
    <select name="arrivee">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo $s['id_station']; ?>"><?php echo $s['nom_station']; ?></option>
        <?php } ?>
    </select>
    Nombre : <input type="number" name="nb" min="1" value="1" required>
    <button name="deplacer">Déplacer</button>
</form>

<?php require 'pied.php'; ?>
