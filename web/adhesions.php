<?php
require 'connexion.php';

// Renouvellement : chaque ligne du tableau a son bouton, avec l'id de l'adhérent
try {
    if (isset($_POST['id_adherent'])) {
        $requete = $pdo->prepare("SELECT renouveler_adhesion(?)");
        $requete->execute([$_POST['id_adherent']]);
        retour("Adhésion renouvelée jusqu'au " . $requete->fetchColumn() . ".");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

// Tous les adhérents, ceux dont l'adhésion a expiré en premier
$adherents = $pdo->query("
    SELECT id_adherent, nom, prenom, date_adhesion,
           CAST(date_adhesion + INTERVAL '1 year' AS DATE) AS date_fin,
           date_adhesion + INTERVAL '1 year' >= CURRENT_DATE AS valide
    FROM adherent
    ORDER BY valide, nom, prenom")->fetchAll();

$titre  = 'Adhésions';
$espace = 'admin';
require 'entete.php';
?>

<table>
    <tr>
        <th>Nom</th>
        <th>Prénom</th>
        <th>Adhésion</th>
        <th>Fin</th>
        <th>Valide</th>
        <th></th>
    </tr>
    <?php foreach ($adherents as $a) { ?>
        <tr>
            <td><?php echo h($a['nom']); ?></td>
            <td><?php echo h($a['prenom']); ?></td>
            <td><?php echo h($a['date_adhesion']); ?></td>
            <td><?php echo h($a['date_fin']); ?></td>
            <td>
                <?php if ($a['valide']) { ?>
                    <span class="badge oui">oui</span>
                <?php } else { ?>
                    <span class="badge non">expirée</span>
                <?php } ?>
            </td>
            <td>
                <form method="post" action="adhesions.php">
                    <input type="hidden" name="id_adherent" value="<?php echo h($a['id_adherent']); ?>">
                    <button>Renouveler</button>
                </form>
            </td>
        </tr>
    <?php } ?>
</table>

<?php require 'pied.php'; ?>
