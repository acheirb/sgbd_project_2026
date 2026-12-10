<?php
require 'connexion.php';

// Paramètres des statistiques ; par défaut, la date du jour et le mois en cours.
$date = $_GET['date'] ?? date('Y-m-d');
$mois = $_GET['mois'] ?? date('n');

// Statistiques (sql/stats.sql) : une seule est affichée à la fois, choisie par
// l'onglet (paramètre GET 'vue'). Seule sa requête est exécutée.
// Troisième élément : paramètre de la fonction ('date', 'mois' ou null).
$vues = [
    'emprunts'      => ['Emprunts par vélo (au total, et sur les 30 derniers jours)',
                        "SELECT * FROM nb_total_emprunts()", null],
    'distances'     => ['Distance totale et moyenne par vélo (semaine choisie, lundi au dimanche)',
                        "SELECT * FROM distances_semaine(?)", 'date'],
    'utilisation'   => ['Vélos ayant fait au moins 10 trajets (30 derniers jours)',
                        "SELECT * FROM utilisation_velos()", null],
    'frequentation' => ['Départs et arrivées par station (mois choisi de cette année)',
                        "SELECT * FROM frequentation_stations(?)", 'mois'],
    'maintenance'   => ["Interventions et durée d'indisponibilité par vélo (dernière année)",
                        "SELECT * FROM stats_maintenance()", null],
    'classement'    => ['Top 3 des stations par commune (départs sur 30 jours)',
                        "SELECT * FROM classement_stations()", null],
];

$vue = $_GET['vue'] ?? 'emprunts';
if (!isset($vues[$vue])) {
    $vue = 'emprunts';
}
[$intitule, $sql, $parametre] = $vues[$vue];

$params = [];
if ($parametre == 'date') {
    $params = [$date];
} elseif ($parametre == 'mois') {
    $params = [$mois];
}
$resultat = rechercher($pdo, $sql, $params);

$titre  = 'Statistiques';
$espace = 'admin';
require 'entete.php';
?>

<div class="onglets">
    <?php foreach ($vues as $cle => $v) { ?>
        <a class="<?php if ($cle == $vue) { echo 'actif'; } ?>"
           href="statistiques.php?vue=<?php echo h($cle); ?>"><?php echo h($v[0]); ?></a>
    <?php } ?>
</div>

<h2><?php echo h($intitule); ?></h2>

<?php if ($parametre == 'date') { ?>
    <form method="get" action="statistiques.php">
        <input type="hidden" name="vue" value="<?php echo h($vue); ?>">
        Semaine du : <input type="date" name="date" value="<?php echo h($date); ?>">
        <button>Actualiser</button>
    </form>
<?php } elseif ($parametre == 'mois') { ?>
    <form method="get" action="statistiques.php">
        <input type="hidden" name="vue" value="<?php echo h($vue); ?>">
        Mois :
        <select name="mois">
            <?php for ($m = 1; $m <= 12; $m++) { ?>
                <option <?php if ($m == $mois) { echo 'selected'; } ?>><?php echo h($m); ?></option>
            <?php } ?>
        </select>
        <button>Actualiser</button>
    </form>
<?php } ?>

<?php champ_recherche(); ?>
<?php tableau($resultat); ?>

<?php require 'pied.php'; ?>
