<?php
require 'connexion.php';

// Sélection depuis l'accueil (adherent.php?id=N) : l'adhérent est mémorisé en session,
// où le lisent les autres pages de l'espace adhérent.
if (isset($_GET['id'])) {
    $requete = $pdo->prepare("SELECT id_adherent, nom, prenom FROM adherent WHERE id_adherent = ?");
    $requete->execute([$_GET['id']]);
    $a = $requete->fetch();
    // Identifiant inconnu : retour à l'accueil.
    if ($a === false) {
        header('Location: index.php');
        exit;
    }
    $_SESSION['id_adherent'] = $a['id_adherent'];
    $_SESSION['nom']         = $a['nom'];
    $_SESSION['prenom']      = $a['prenom'];
}

// Aucun adhérent sélectionné : retour à l'accueil.
if (!isset($_SESSION['id_adherent'])) {
    header('Location: index.php');
    exit;
}

// Restitution envoyée par le panneau d'emprunt (emprunt_en_cours.php).
try {
    if (isset($_POST['restituer'])) {
        // restituer() ne contrôle que la référence du vélo : on vérifie ici que l'emprunt
        // en cours appartient à l'adhérent sélectionné.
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
    // Résiliation par l'adhérent lui-même (refusée s'il a un emprunt en cours)
    if (isset($_POST['resilier'])) {
        $requete = $pdo->prepare("SELECT resilier_adhesion(?)");
        $requete->execute([$_SESSION['id_adherent']]);
        retour("Votre adhésion est résiliée. Votre historique reste consultable.");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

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
        <?php if ($adhesion['date_resiliation'] !== null) { ?>
            <span class="badge resiliee">Résiliée le <?php echo h($adhesion['date_resiliation']); ?></span>
            : vous ne pouvez plus emprunter de vélo.
        <?php } elseif ($adhesion['valide']) { ?>
            <span class="badge oui">Valide</span>
        <?php } else { ?>
            <span class="badge non">Expirée</span> : vous ne pouvez plus emprunter de vélo.
        <?php } ?>

        <?php if ($adhesion['date_resiliation'] === null) { ?>
            <form method="post" action="adherent.php">
                <button name="resilier" class="danger"
                        onclick="return confirm('Résilier votre adhésion ? Vous ne pourrez plus emprunter de vélo.');">
                    Résilier mon adhésion
                </button>
            </form>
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
