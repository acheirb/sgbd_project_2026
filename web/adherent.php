<?php
require 'connexion.php';

// Arrivée depuis l'accueil (adherent.php?id=3) : on retient l'adhérent choisi dans la session.
// Les autres pages de l'adhérent liront $_SESSION au lieu de recevoir l'id dans l'URL.
if (isset($_GET['id'])) {
    $requete = $pdo->prepare("SELECT id_adherent, nom, prenom FROM adherent WHERE id_adherent = ?");
    $requete->execute([$_GET['id']]);
    $a = $requete->fetch();
    // Identifiant inconnu : on ne retient rien et on retourne à l'accueil
    if ($a === false) {
        header('Location: index.php');
        exit;
    }
    $_SESSION['id_adherent'] = $a['id_adherent'];
    $_SESSION['nom']         = $a['nom'];
    $_SESSION['prenom']      = $a['prenom'];
}

// Aucun adhérent choisi : retour à l'accueil
if (!isset($_SESSION['id_adherent'])) {
    header('Location: index.php');
    exit;
}

// Restitution, envoyée par la fenêtre "emprunt en cours" (emprunt_en_cours.php)
try {
    if (isset($_POST['restituer'])) {
        // On ne peut rendre que son propre vélo : on vérifie que cet emprunt en cours
        // appartient bien à l'adhérent connecté.
        $requete = $pdo->prepare("SELECT 1 FROM emprunt
                                  WHERE reference = ? AND id_adherent = ? AND date_heure_arrivee IS NULL");
        $requete->execute([$_POST['reference'], $_SESSION['id_adherent']]);
        if ($requete->fetch() === false) {
            $erreur = "vous n'avez pas d'emprunt en cours pour le vélo " . $_POST['reference'] . ".";
        } else {
            $requete = $pdo->prepare("SELECT restituer(?, ?)");
            $requete->execute([$_POST['reference'], $_POST['station']]);
            retour("Vélo " . $_POST['reference'] . " rendu. Merci !");
        }
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

// Son adhésion (fonction adhesion de consult.sql) : une seule ligne
$requete = $pdo->prepare("SELECT * FROM adhesion(?, ?)");
$requete->execute([$_SESSION['nom'], $_SESSION['prenom']]);
$adhesion = $requete->fetch();

$titre  = 'Bonjour ' . $_SESSION['prenom'];
$espace = 'adherent';
require 'entete.php';
?>

<div class="cartes">
    <div class="carte">
        <h2>Mon adhésion</h2>
        <p>
            Depuis le <?php echo h($adhesion['date_adhesion']); ?><br>
            Jusqu'au <?php echo h($adhesion['date_fin']); ?>
        </p>
        <?php if ($adhesion['valide']) { ?>
            <span class="badge oui">Valide</span>
        <?php } else { ?>
            <span class="badge non">Expirée</span> : vous ne pouvez plus emprunter de vélo.
        <?php } ?>
    </div>

    <div class="carte">
        <h2>Que voulez-vous faire ?</h2>
        <ul>
            <li><a href="emprunter.php">Emprunter un vélo</a></li>
            <li><a href="historique.php">Voir mon historique</a></li>
            <li><a href="stations.php">Voir les stations</a></li>
            <li><a href="stations_commune.php">Chercher les stations d'une commune</a></li>
        </ul>
    </div>
</div>

<?php require 'pied.php'; ?>
