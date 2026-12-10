<?php
require 'connexion.php';

$adherents = $pdo->query("SELECT id_adherent, nom, prenom FROM adherent ORDER BY nom, prenom")->fetchAll();

$titre  = 'Bienvenue';
$espace = null;
require 'entete.php';
?>

<div class="cartes">
    <div class="carte">
        <h2>Je suis adhérent</h2>
        <form method="get" action="adherent.php">
            <select name="id">
                <?php foreach ($adherents as $a) { ?>
                    <option value="<?php echo h($a['id_adherent']); ?>">
                        <?php echo h($a['nom'] . ' ' . $a['prenom']); ?>
                    </option>
                <?php } ?>
            </select>
            <button>Entrer</button>
        </form>
    </div>

    <div class="carte">
        <h2>Je suis administrateur</h2>
        <p>Consultations, statistiques et gestion de la flotte.</p>
        <p><a href="admin.php">Espace administration</a></p>
    </div>
</div>

<?php require 'pied.php'; ?>
