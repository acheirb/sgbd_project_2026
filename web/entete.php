<?php
// entete.php : le début de chaque page (head, CSS, barre de navigation, messages).
// Avant de faire  require 'entete.php';  la page définit :
//   $titre  : le titre de la page
//   $espace : 'adherent', 'admin' ou null (pages communes) -> choisit les liens du menu
//   et si besoin $message (succès, en vert) ou $erreur (refus, en rouge).

// Écrit un lien du menu. Si c'est la page affichée, il reçoit la classe "actif"
// (basename($_SERVER['PHP_SELF']) = le nom du fichier de la page, ex. "emprunter.php").
function lien($page, $texte) {
    $classe = '';
    if (basename($_SERVER['PHP_SELF']) == $page) {
        $classe = 'actif';
    }
    echo "<a class='$classe' href='$page'>$texte</a>";
}

// Message de succès laissé par retour() avant le rechargement de la page
if (isset($_SESSION['flash'])) {
    $message = $_SESSION['flash'];
    unset($_SESSION['flash']);
}
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title><?php echo h($titre); ?></title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<nav>
    <a class="logo" href="index.php">Flotte de vélos</a>

    <?php if ($espace == 'adherent') { ?>
        <?php lien('adherent.php', 'Mon espace'); ?>
        <?php lien('emprunter.php', 'Emprunter'); ?>
        <?php lien('historique.php', 'Historique'); ?>
        <?php lien('stations.php', 'Stations'); ?>
        <span class="qui">
            <?php echo h($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?>
            · <a href="index.php">changer</a>
        </span>

    <?php } elseif ($espace == 'admin') { ?>
        <?php lien('admin.php', 'Tableau de bord'); ?>
        <?php lien('consultations.php', 'Consultations'); ?>
        <?php lien('statistiques.php', 'Statistiques'); ?>
        <?php lien('maintenance.php', 'Maintenance'); ?>
        <?php lien('adhesions.php', 'Adhésions'); ?>
        <?php lien('deplacer.php', 'Déplacer'); ?>
        <?php lien('gestion.php', 'Gestion'); ?>
        <span class="qui">Administrateur · <a href="index.php">changer</a></span>

    <?php } else { ?>
        <?php lien('index.php', 'Accueil'); ?>
        <?php if (isset($_SESSION['id_adherent'])) { ?>
            <?php lien('adherent.php', 'Espace adhérent'); ?>
        <?php } ?>
        <?php lien('admin.php', 'Administration'); ?>
    <?php } ?>
</nav>

<?php
// Sur les pages de l'adhérent : la fenêtre de l'emprunt en cours (s'il y en a un)
if ($espace == 'adherent') {
    require 'emprunt_en_cours.php';
}
?>

<main>

<h1><?php echo h($titre); ?></h1>

<?php if (isset($message)) { ?>
    <p class="message succes"><?php echo h($message); ?></p>
<?php } ?>
<?php if (isset($erreur)) { ?>
    <p class="message erreur">Refusé : <?php echo h($erreur); ?></p>
<?php } ?>
