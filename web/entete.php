<?php
// entete.php : le début de chaque page (head, CSS, barre de navigation, messages).
// Avant de faire  require 'entete.php';  la page définit :
//   $titre  : le titre de la page
//   $espace : 'adherent', 'admin' ou null (pages communes) -> choisit les liens du menu
//   et si besoin $message (succès, en vert) ou $erreur (refus, en rouge).
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?php echo $titre; ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
    <a class="logo" href="index.php">Flotte de vélos</a>

    <?php if ($espace == 'adherent') { ?>
        <a href="adherent.php">Mon espace</a>
        <a href="emprunter.php">Emprunter</a>
        <a href="historique.php">Historique</a>
        <a href="stations.php">Stations</a>
        <span class="qui">
            <?php echo $_SESSION['prenom'] . ' ' . $_SESSION['nom']; ?>
            · <a href="index.php">changer</a>
        </span>

    <?php } elseif ($espace == 'admin') { ?>
        <a href="admin.php">Administration</a>
        <a href="consultations.php">Consultations</a>
        <a href="statistiques.php">Statistiques</a>
        <a href="gestion.php">Gestion</a>
        <span class="qui">Administrateur · <a href="index.php">changer</a></span>

    <?php } else { ?>
        <a href="index.php">Accueil</a>
        <?php if (isset($_SESSION['id_adherent'])) { ?>
            <a href="adherent.php">Espace adhérent</a>
        <?php } ?>
        <a href="admin.php">Administration</a>
    <?php } ?>
</nav>

<?php
// Sur les pages de l'adhérent : la fenêtre de l'emprunt en cours (s'il y en a un)
if ($espace == 'adherent') {
    require 'emprunt_en_cours.php';
}
?>

<main>

<h1><?php echo $titre; ?></h1>

<?php if (isset($message)) { ?>
    <p class="message succes"><?php echo $message; ?></p>
<?php } ?>
<?php if (isset($erreur)) { ?>
    <p class="message erreur">Refusé : <?php echo $erreur; ?></p>
<?php } ?>
