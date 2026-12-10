<?php
require 'connexion.php';

if (!isset($_SESSION['id_adherent'])) {
    header('Location: index.php');
    exit;
}

$historique = rechercher($pdo, "SELECT * FROM historique_adherent(?, ?)",
                         [$_SESSION['nom'], $_SESSION['prenom']]);

$titre  = 'Mon historique';
$espace = 'adherent';
require 'entete.php';
?>

<?php champ_recherche(); ?>
<?php tableau($historique); ?>

<?php require 'pied.php'; ?>
