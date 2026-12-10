<?php
require 'connexion.php';

// Appelle une fonction SQL de sql/update.sql avec les valeurs du formulaire
// et renvoie ce qu'elle retourne (un id, 'supprimé', ...).
// Une valeur vide devient NULL (utile pour "laisser inchangé").
function appeler($pdo, $sql, $valeurs) {
    foreach ($valeurs as $i => $v) {
        if ($v === '') { $valeurs[$i] = null; }
    }
    $requete = $pdo->prepare($sql);
    $requete->execute($valeurs);
    return $requete->fetchColumn();
}

// Chaque formulaire a un bouton avec un nom différent : c'est ce qui permet de savoir
// lequel a été envoyé. Si une fonction ou un trigger refuse, on affiche son message.
try {
    // ---- Ajouts ----
    if (isset($_POST['ajouter_commune'])) {
        $id = appeler($pdo, "SELECT ajouter_commune(?, ?)", [$_POST['nom'], $_POST['code_postal']]);
        retour("Commune " . $_POST['nom'] . " ajoutée (n° $id).");
    }
    if (isset($_POST['ajouter_adherent'])) {
        $id = appeler($pdo, "SELECT ajouter_adherent(?, ?, ?, ?, ?, ?)",
            [$_POST['nom'], $_POST['prenom'], $_POST['adresse'], $_POST['email'],
             $_POST['telephone'], $_POST['commune']]);
        retour("Adhérent " . $_POST['prenom'] . " " . $_POST['nom'] . " inscrit (n° $id).");
    }
    if (isset($_POST['ajouter_station'])) {
        $id = appeler($pdo, "SELECT ajouter_station(?, ?, ?, ?, ?, ?)",
            [$_POST['nom'], $_POST['adresse'], $_POST['latitude'], $_POST['longitude'],
             $_POST['nb_bornes'], $_POST['commune']]);
        retour("Station " . $_POST['nom'] . " ajoutée (n° $id).");
    }
    if (isset($_POST['ajouter_velo'])) {
        $ref = appeler($pdo, "SELECT ajouter_velo(?, ?, ?, ?)",
            [$_POST['reference'], $_POST['modele'], $_POST['station'], $_POST['batterie']]);
        retour("Vélo $ref ajouté.");
    }

    // ---- Modifications ----
    if (isset($_POST['modifier_batterie'])) {
        appeler($pdo, "SELECT modifier_batterie(?, ?)", [$_POST['reference'], $_POST['niveau']]);
        retour("Batterie du vélo " . $_POST['reference'] . " mise à " . $_POST['niveau'] . " %.");
    }
    if (isset($_POST['modifier_adherent'])) {
        appeler($pdo, "SELECT modifier_adherent(?, ?, ?, ?)",
            [$_POST['id_adherent'], $_POST['email'], $_POST['telephone'], $_POST['adresse']]);
        retour("Coordonnées de l'adhérent modifiées.");
    }
    if (isset($_POST['modifier_capacite'])) {
        appeler($pdo, "SELECT modifier_capacite(?, ?)", [$_POST['station'], $_POST['nb_bornes']]);
        retour("Capacité de la station modifiée : " . $_POST['nb_bornes'] . " bornes.");
    }
    if (isset($_POST['hors_service'])) {
        appeler($pdo, "SELECT mettre_hors_service(?)", [$_POST['reference']]);
        retour("Vélo " . $_POST['reference'] . " mis hors service.");
    }
    if (isset($_POST['remettre'])) {
        appeler($pdo, "SELECT remettre_en_service(?, ?)", [$_POST['reference'], $_POST['station']]);
        retour("Vélo " . $_POST['reference'] . " remis en service.");
    }

    // ---- Suppressions ----
    if (isset($_POST['supprimer_adherent'])) {
        $resultat = appeler($pdo, "SELECT supprimer_adherent(?)", [$_POST['id_adherent']]);
        retour("Adhérent $resultat.");
    }
    if (isset($_POST['supprimer_velo'])) {
        $resultat = appeler($pdo, "SELECT supprimer_velo(?)", [$_POST['reference']]);
        retour("Vélo " . $_POST['reference'] . " : $resultat.");
    }
    if (isset($_POST['supprimer_station'])) {
        appeler($pdo, "SELECT supprimer_station(?)", [$_POST['station']]);
        retour("Station supprimée.");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

// Les listes pour remplir les menus déroulants (lues APRÈS les actions)
$communes  = $pdo->query("SELECT nom_commune FROM commune ORDER BY nom_commune")->fetchAll();
$modeles   = $pdo->query("SELECT id_modele, marque, nom_modele FROM modele ORDER BY marque, nom_modele")->fetchAll();
$stations  = $pdo->query("SELECT id_station, nom_station FROM station ORDER BY nom_station")->fetchAll();
$velos     = $pdo->query("SELECT reference, etat FROM velo ORDER BY reference")->fetchAll();
$velos_hs  = $pdo->query("SELECT reference FROM velo WHERE etat = 'hors_service' ORDER BY reference")->fetchAll();
$adherents = $pdo->query("SELECT id_adherent, nom, prenom FROM adherent ORDER BY nom, prenom")->fetchAll();

$titre  = 'Gestion';
$espace = 'admin';
require 'entete.php';
?>

<ul class="sommaire">
    <li><a href="#ajouts">Ajouts : commune, adhérent, station, vélo</a></li>
    <li><a href="#modifs">Modifications : batterie, coordonnées, capacité, hors service</a></li>
    <li><a href="#suppr">Suppressions : adhérent, vélo, station</a></li>
</ul>

<!-- ======================= AJOUTS ======================= -->
<h2 id="ajouts">Ajouts</h2>

<h3>Nouvelle commune</h3>
<form method="post" action="gestion.php">
    Nom : <input type="text" name="nom" required>
    Code postal : <input type="text" name="code_postal" size="6" required>
    <button name="ajouter_commune">Ajouter</button>
</form>

<h3>Inscrire un adhérent</h3>
<form method="post" action="gestion.php">
    Nom : <input type="text" name="nom" required>
    Prénom : <input type="text" name="prenom" required>
    Adresse : <input type="text" name="adresse" required>
    Email : <input type="email" name="email" required>
    Téléphone : <input type="text" name="telephone" required>
    Commune :
    <select name="commune">
        <?php foreach ($communes as $c) { ?>
            <option><?php echo h($c['nom_commune']); ?></option>
        <?php } ?>
    </select>
    <button name="ajouter_adherent">Inscrire</button>
</form>
<p>L'adhésion démarre aujourd'hui et dure un an.</p>

<h3>Nouvelle station</h3>
<form method="post" action="gestion.php">
    Nom : <input type="text" name="nom" required>
    Adresse : <input type="text" name="adresse" required>
    Latitude : <input type="number" name="latitude" step="any" min="-90" max="90" required>
    Longitude : <input type="number" name="longitude" step="any" min="-180" max="180" required>
    Bornes : <input type="number" name="nb_bornes" min="1" value="10" required>
    Commune :
    <select name="commune">
        <?php foreach ($communes as $c) { ?>
            <option><?php echo h($c['nom_commune']); ?></option>
        <?php } ?>
    </select>
    <button name="ajouter_station">Ajouter</button>
</form>

<h3>Nouveau vélo</h3>
<form method="post" action="gestion.php">
    Référence : <input type="text" name="reference" maxlength="10" size="8" required>
    Modèle :
    <select name="modele">
        <?php foreach ($modeles as $m) { ?>
            <option value="<?php echo h($m['id_modele']); ?>">
                <?php echo h($m['marque'] . ' ' . $m['nom_modele']); ?>
            </option>
        <?php } ?>
    </select>
    Station :
    <select name="station">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo h($s['id_station']); ?>"><?php echo h($s['nom_station']); ?></option>
        <?php } ?>
    </select>
    Batterie (%) : <input type="number" name="batterie" min="0" max="100" value="100" required>
    <button name="ajouter_velo">Ajouter</button>
</form>
<p>Le vélo est disponible dès son ajout ; refusé si la station est pleine.</p>

<!-- ======================= MODIFICATIONS ======================= -->
<h2 id="modifs">Modifications</h2>

<h3>Niveau de batterie d'un vélo</h3>
<form method="post" action="gestion.php">
    Vélo :
    <select name="reference">
        <?php foreach ($velos as $v) { ?>
            <option value="<?php echo h($v['reference']); ?>"><?php echo h($v['reference'] . ' (' . $v['etat'] . ')'); ?></option>
        <?php } ?>
    </select>
    Niveau (%) : <input type="number" name="niveau" min="0" max="100" required>
    <button name="modifier_batterie">Modifier</button>
</form>

<h3>Coordonnées d'un adhérent</h3>
<form method="post" action="gestion.php">
    Adhérent :
    <select name="id_adherent">
        <?php foreach ($adherents as $a) { ?>
            <option value="<?php echo h($a['id_adherent']); ?>"><?php echo h($a['nom'] . ' ' . $a['prenom']); ?></option>
        <?php } ?>
    </select>
    Email : <input type="email" name="email">
    Téléphone : <input type="text" name="telephone">
    Adresse : <input type="text" name="adresse">
    <button name="modifier_adherent">Modifier</button>
</form>
<p>Un champ laissé vide reste inchangé.</p>

<h3>Capacité d'une station</h3>
<form method="post" action="gestion.php">
    Station :
    <select name="station">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo h($s['id_station']); ?>"><?php echo h($s['nom_station']); ?></option>
        <?php } ?>
    </select>
    Bornes : <input type="number" name="nb_bornes" min="1" required>
    <button name="modifier_capacite">Modifier</button>
</form>
<p>Refusé si la station contient plus de vélos que ce nombre de bornes.</p>

<h3>Mettre un vélo hors service</h3>
<form method="post" action="gestion.php">
    Vélo :
    <select name="reference">
        <?php foreach ($velos as $v) { ?>
            <option value="<?php echo h($v['reference']); ?>"><?php echo h($v['reference'] . ' (' . $v['etat'] . ')'); ?></option>
        <?php } ?>
    </select>
    <button name="hors_service">Mettre hors service</button>
</form>

<h3>Remettre en service un vélo hors service</h3>
<?php if (count($velos_hs) == 0) { ?>
    <p>Aucun vélo hors service.</p>
<?php } else { ?>
    <form method="post" action="gestion.php">
        Vélo :
        <select name="reference">
            <?php foreach ($velos_hs as $v) { ?>
                <option><?php echo h($v['reference']); ?></option>
            <?php } ?>
        </select>
        Station où le garer :
        <select name="station">
            <?php foreach ($stations as $s) { ?>
                <option value="<?php echo h($s['id_station']); ?>"><?php echo h($s['nom_station']); ?></option>
            <?php } ?>
        </select>
        <button name="remettre">Remettre en service</button>
    </form>
<?php } ?>

<!-- ======================= SUPPRESSIONS ======================= -->
<h2 id="suppr">Suppressions</h2>
<p>L'historique (emprunts, interventions) n'est jamais détruit.</p>

<h3>Supprimer un adhérent</h3>
<form method="post" action="gestion.php">
    <select name="id_adherent">
        <?php foreach ($adherents as $a) { ?>
            <option value="<?php echo h($a['id_adherent']); ?>"><?php echo h($a['nom'] . ' ' . $a['prenom']); ?></option>
        <?php } ?>
    </select>
    <button name="supprimer_adherent" onclick="return confirm('Supprimer cet adhérent ?');">Supprimer</button>
</form>
<p>Sans historique d'emprunts : supprimé. Avec historique : anonymisé. Refusé s'il a un emprunt en cours.</p>

<h3>Supprimer un vélo</h3>
<form method="post" action="gestion.php">
    <select name="reference">
        <?php foreach ($velos as $v) { ?>
            <option value="<?php echo h($v['reference']); ?>"><?php echo h($v['reference'] . ' (' . $v['etat'] . ')'); ?></option>
        <?php } ?>
    </select>
    <button name="supprimer_velo" onclick="return confirm('Supprimer ce vélo ?');">Supprimer</button>
</form>
<p>Sans historique : supprimé. Avec historique : retiré du service (hors service, sans station). Refusé s'il est en cours d'utilisation.</p>

<h3>Supprimer une station</h3>
<form method="post" action="gestion.php">
    <select name="station">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo h($s['id_station']); ?>"><?php echo h($s['nom_station']); ?></option>
        <?php } ?>
    </select>
    <button name="supprimer_station" onclick="return confirm('Supprimer cette station ?');">Supprimer</button>
</form>
<p>Refusé si des vélos y sont garés (les déplacer d'abord) ou si elle apparaît dans l'historique des emprunts.</p>

<?php require 'pied.php'; ?>
