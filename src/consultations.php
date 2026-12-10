<?php
require 'connexion.php';

// Consultations (sql/consult.sql) : une seule est affichée à la fois, choisie par
// l'onglet (paramètre GET 'vue'). Seule sa requête est exécutée.
$vues = [
    'stations_chargees' => ['Stations avec au moins 2 vélos disponibles chargés à plus de 50 %',
                            "SELECT * FROM stations_velos_charges()"],
    'en_utilisation'    => ["Vélos en cours d'utilisation",
                            "SELECT * FROM velos_en_cours()"],
    'deux_velos'        => ['Adhérents ayant emprunté 2 vélos différents le même jour',
                            "SELECT * FROM adherents_multi_velos_jour()"],
    'jamais'            => ['Vélos jamais empruntés',
                            "SELECT * FROM velos_jamais_empruntes()"],
    'maintenance'       => ['Vélos en maintenance et leur dernière intervention',
                            "SELECT * FROM velos_en_maintenance()"],
    'empruntables'      => ["Vélos empruntables (disponibles, batterie d'au moins 20 %)",
                            "SELECT * FROM velos_empruntables()"],
    'durees'            => ['Durée de chaque trajet terminé',
                            "SELECT * FROM durees_trajets()"],
    'distance'          => ['Distance entre deux stations', null],
];

$vue = $_GET['vue'] ?? 'stations_chargees';
if (!isset($vues[$vue])) {
    $vue = 'stations_chargees';
}
[$intitule, $sql] = $vues[$vue];

if ($sql !== null) {
    $resultat = rechercher($pdo, $sql);
}

// Distance entre deux stations (distance_entre) : seule consultation paramétrée.
if ($vue == 'distance') {
    $stations  = $pdo->query("SELECT id_station, nom_station FROM station ORDER BY nom_station")->fetchAll();
    $station_a = $_GET['a'] ?? null;
    $station_b = $_GET['b'] ?? null;
    $distance  = null;
    if ($station_a !== null && $station_b !== null) {
        $requete = $pdo->prepare("SELECT distance_entre(?, ?)");
        $requete->execute([$station_a, $station_b]);
        $distance = $requete->fetchColumn();
    }
}

$titre  = 'Consultations';
$espace = 'admin';
require 'entete.php';
?>

<div class="onglets">
    <?php foreach ($vues as $cle => $v) { ?>
        <a class="<?php if ($cle == $vue) { echo 'actif'; } ?>"
           href="consultations.php?vue=<?php echo h($cle); ?>"><?php echo h($v[0]); ?></a>
    <?php } ?>
</div>

<h2><?php echo h($intitule); ?></h2>

<?php if ($sql !== null) { ?>
    <?php champ_recherche(); ?>
    <?php tableau($resultat); ?>

<?php } else { ?>
    <p>Valeur enregistrée si elle existe, sinon estimation d'après les coordonnées GPS.</p>
    <form method="get" action="consultations.php">
        <input type="hidden" name="vue" value="distance">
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
<?php } ?>

<?php require 'pied.php'; ?>
