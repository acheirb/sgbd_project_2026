<?php
require 'connexion.php';

if (!isset($_SESSION['id_adherent'])) {
    header('Location: index.php');
    exit;
}

// Fonction historique_adherent de consult.sql, avec le nom et le prénom gardés en session
$requete = $pdo->prepare("SELECT * FROM historique_adherent(?, ?)");
$requete->execute([$_SESSION['nom'], $_SESSION['prenom']]);
$historique = $requete->fetchAll();

$titre  = 'Mon historique';
$espace = 'adherent';
require 'entete.php';
?>

<?php tableau($historique); ?>

<?php require 'pied.php'; ?>
