<?php
require 'connexion.php';

// Les deux paramètres du formulaire. Au premier affichage ils ne sont pas dans l'URL :
// on prend alors la date du jour et le mois en cours.
// ($a ?? $b  veut dire : $a s'il existe, sinon $b)
$date = $_GET['date'] ?? date('Y-m-d');
$mois = $_GET['mois'] ?? date('n');

// Les fonctions de sql/stats.sql
$emprunts    = $pdo->query("SELECT * FROM nb_total_emprunts()")->fetchAll();
$utilisation = $pdo->query("SELECT * FROM utilisation_velos()")->fetchAll();
$maintenance = $pdo->query("SELECT * FROM stats_maintenance()")->fetchAll();
$classement  = $pdo->query("SELECT * FROM classement_stations()")->fetchAll();

$requete = $pdo->prepare("SELECT * FROM velo_2(?)");
$requete->execute([$date]);
$distances = $requete->fetchAll();

$requete = $pdo->prepare("SELECT * FROM frequentation_stations(?)");
$requete->execute([$mois]);
$frequentation = $requete->fetchAll();

$titre  = 'Statistiques';
$espace = 'admin';
require 'entete.php';
?>

<form method="get" action="statistiques.php">
    Date (distances) : <input type="date" name="date" value="<?php echo $date; ?>">
    Mois (fréquentation) :
    <select name="mois">
        <?php for ($m = 1; $m <= 12; $m++) { ?>
            <option <?php if ($m == $mois) { echo 'selected'; } ?>><?php echo $m; ?></option>
        <?php } ?>
    </select>
    <button>Actualiser</button>
</form>

<h2>Emprunts et adhérents différents par vélo (30 derniers jours)</h2>
<?php tableau($emprunts); ?>

<h2>Distance totale et moyenne par vélo (7 jours avant le <?php echo $date; ?>)</h2>
<?php tableau($distances); ?>

<h2>Vélos ayant fait au moins 10 trajets (30 derniers jours)</h2>
<?php tableau($utilisation); ?>

<h2>Départs et arrivées par station (mois <?php echo $mois; ?> de cette année)</h2>
<?php tableau($frequentation); ?>

<h2>Interventions et durée d'indisponibilité par vélo (dernière année)</h2>
<?php tableau($maintenance); ?>

<h2>Top 3 des stations par commune (départs sur 30 jours)</h2>
<?php tableau($classement); ?>

<?php require 'pied.php'; ?>
