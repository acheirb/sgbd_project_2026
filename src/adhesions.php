<?php
require 'connexion.php';

try {
    if (isset($_POST['renouveler'])) {
        $requete = $pdo->prepare("SELECT renouveler_adhesion(?)");
        $requete->execute([$_POST['id_adherent']]);
        retour("Adhésion renouvelée jusqu'au " . $requete->fetchColumn() . ".");
    }
    if (isset($_POST['resilier'])) {
        $requete = $pdo->prepare("SELECT resilier_adhesion(?)");
        $requete->execute([$_POST['id_adherent']]);
        retour("Adhésion résiliée le " . $requete->fetchColumn() . ".");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

// Validité calculée par adhesion_valide() (create.sql) ; adhésions non valides en tête.
// Liste filtrée par la recherche (nom, prénom, dates...).
$adherents = rechercher($pdo, "
    SELECT id_adherent, nom, prenom, date_adhesion,
           CAST(date_adhesion + INTERVAL '1 year' AS DATE) AS date_fin,
           date_resiliation,
           adhesion_valide(id_adherent) AS valide
    FROM adherent
    ORDER BY valide, nom, prenom");
$tronque = limiter($adherents);

$titre  = 'Adhésions';
$espace = 'admin';
require 'entete.php';
?>

<p>Résilier conserve l'adhérent et son historique ; renouveler une adhésion résiliée la réactive.</p>

<?php champ_recherche(); ?>

<table>
    <tr>
        <th>Nom</th>
        <th>Prénom</th>
        <th>Adhésion</th>
        <th>Fin</th>
        <th>Statut</th>
        <th></th>
    </tr>
    <?php foreach ($adherents as $a) { ?>
        <tr>
            <td><?php echo h($a['nom']); ?></td>
            <td><?php echo h($a['prenom']); ?></td>
            <td><?php echo h($a['date_adhesion']); ?></td>
            <td><?php echo h($a['date_fin']); ?></td>
            <td>
                <?php if ($a['date_resiliation'] !== null) { ?>
                    <span class="badge resiliee">résiliée le <?php echo h($a['date_resiliation']); ?></span>
                <?php } elseif ($a['valide']) { ?>
                    <span class="badge oui">valide</span>
                <?php } else { ?>
                    <span class="badge non">expirée</span>
                <?php } ?>
            </td>
            <td>
                <form method="post" action="<?php echo h($_SERVER['REQUEST_URI']); ?>">
                    <input type="hidden" name="id_adherent" value="<?php echo h($a['id_adherent']); ?>">
                    <button name="renouveler">Renouveler</button>
                    <?php if ($a['date_resiliation'] === null) { ?>
                        <button name="resilier" class="danger"
                                onclick="return confirm('Résilier cette adhésion ?');">
                            Résilier
                        </button>
                    <?php } ?>
                </form>
            </td>
        </tr>
    <?php } ?>
</table>
<?php if ($tronque) { note_limite(); } ?>

<?php require 'pied.php'; ?>
