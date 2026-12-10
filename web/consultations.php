<?php
require 'connexion.php';

// Les fonctions de sql/consult.sql qui n'ont pas de paramètre :
// pas de formulaire, donc un simple query() suffit.
$stations_chargees = $pdo->query("SELECT * FROM stations_velos_charges()")->fetchAll();
$en_utilisation    = $pdo->query("SELECT * FROM velos_en_cours()")->fetchAll();
$deux_velos        = $pdo->query("SELECT * FROM adherents_multi_velos_jour()")->fetchAll();
$jamais            = $pdo->query("SELECT * FROM velos_jamais_empruntes()")->fetchAll();
$maintenance       = $pdo->query("SELECT * FROM velos_en_maintenance()")->fetchAll();
$empruntables      = $pdo->query("SELECT * FROM velos_empruntables()")->fetchAll();
$durees            = $pdo->query("SELECT * FROM durees_trajets()")->fetchAll();

// Distance entre deux stations (fonction distance_entre) : seule consultation à formulaire ici
$stations = $pdo->query("SELECT id_station, nom_station FROM station ORDER BY nom_station")->fetchAll();
$station_a = $_GET['a'] ?? null;
$station_b = $_GET['b'] ?? null;
$distance  = null;
if ($station_a !== null && $station_b !== null) {
    $requete = $pdo->prepare("SELECT distance_entre(?, ?)");
    $requete->execute([$station_a, $station_b]);
    $distance = $requete->fetchColumn();
}

$titre  = 'Consultations';
$espace = 'admin';
require 'entete.php';
?>

<!-- Sommaire : chaque lien "#s1" fait défiler jusqu'au titre qui a id="s1" -->
<ul class="sommaire">
    <li><a href="#s1">Stations avec au moins 2 vélos disponibles chargés à plus de 50 %</a></li>
    <li><a href="#s2">Vélos en cours d'utilisation</a></li>
    <li><a href="#s3">Adhérents ayant emprunté 2 vélos différents le même jour</a></li>
    <li><a href="#s4">Vélos jamais empruntés</a></li>
    <li><a href="#s5">Vélos en maintenance et leur dernière intervention</a></li>
    <li><a href="#s6">Vélos empruntables (disponibles, batterie d'au moins 20 %)</a></li>
    <li><a href="#s7">Durée de chaque trajet terminé</a></li>
    <li><a href="#s8">Distance entre deux stations</a></li>
</ul>

<h2 id="s1">Stations avec au moins 2 vélos disponibles chargés à plus de 50 %</h2>
<?php tableau($stations_chargees); ?>

<h2 id="s2">Vélos en cours d'utilisation</h2>
<?php tableau($en_utilisation); ?>

<h2 id="s3">Adhérents ayant emprunté 2 vélos différents le même jour</h2>
<?php tableau($deux_velos); ?>

<h2 id="s4">Vélos jamais empruntés</h2>
<?php tableau($jamais); ?>

<h2 id="s5">Vélos en maintenance et leur dernière intervention</h2>
<?php tableau($maintenance); ?>

<h2 id="s6">Vélos empruntables (disponibles, batterie d'au moins 20 %)</h2>
<?php tableau($empruntables); ?>

<h2 id="s7">Durée de chaque trajet terminé</h2>
<?php tableau($durees); ?>

<h2 id="s8">Distance entre deux stations</h2>
<p>Valeur enregistrée si elle existe, sinon estimation d'après les coordonnées GPS.</p>
<form method="get" action="consultations.php#s8">
    De :
    <select name="a">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo h($s['id_station']); ?>"
                <?php if ($s['id_station'] == $station_a) { echo 'selected'; } ?>>
                <?php echo h($s['nom_station']); ?>
            </option>
        <?php } ?>
    </select>
    à :
    <select name="b">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo h($s['id_station']); ?>"
                <?php if ($s['id_station'] == $station_b) { echo 'selected'; } ?>>
                <?php echo h($s['nom_station']); ?>
            </option>
        <?php } ?>
    </select>
    <button>Calculer</button>
</form>
<?php if ($distance !== null) { ?>
    <p>Distance : <b><?php echo h($distance); ?> km</b></p>
<?php } ?>

<?php require 'pied.php'; ?>
