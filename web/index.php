<?php
require 'connexion.php';

// Choix de l'adhérent par recherche sur son nom ou son prénom (20 résultats au plus),
// plutôt qu'un menu déroulant contenant tous les adhérents.
$nom = trim($_GET['nom'] ?? '');
$adherents = [];
if ($nom !== '') {
    $requete = $pdo->prepare("SELECT id_adherent, nom, prenom, email
                              FROM adherent
                              WHERE nom || ' ' || prenom ILIKE ? OR prenom || ' ' || nom ILIKE ?
                              ORDER BY nom, prenom
                              LIMIT 20");
    $requete->execute(['%' . $nom . '%', '%' . $nom . '%']);
    $adherents = $requete->fetchAll();
}

$titre  = 'Bienvenue';
$espace = null;
require 'entete.php';
?>

<div class="cartes">
    <div class="carte">
        <h2>Je suis adhérent</h2>
        <form method="get" action="index.php">
            <input type="search" name="nom" placeholder="Nom ou prénom" value="<?php echo h($nom); ?>" required>
            <button>Rechercher</button>
        </form>

        <?php if ($nom !== '') { ?>
            <?php if (count($adherents) == 0) { ?>
                <p>Aucun adhérent trouvé.</p>
            <?php } else { ?>
                <ul class="choix">
                    <?php foreach ($adherents as $a) { ?>
                        <li>
                            <a href="adherent.php?id=<?php echo h($a['id_adherent']); ?>">
                                <?php echo h($a['nom'] . ' ' . $a['prenom']); ?>
                            </a>
                            <small><?php echo h($a['email']); ?></small>
                        </li>
                    <?php } ?>
                </ul>
                <?php if (count($adherents) == 20) { ?>
                    <p class="note">20 premiers résultats : précisez le nom.</p>
                <?php } ?>
            <?php } ?>
        <?php } ?>
    </div>

    <div class="carte">
        <h2>Je suis administrateur</h2>
        <p>Consultations, statistiques et gestion de la flotte.</p>
        <p><a href="admin.php">Espace administration</a></p>
    </div>
</div>

<?php require 'pied.php'; ?>
