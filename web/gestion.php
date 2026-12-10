<?php
require 'connexion.php';

// Exécute une fonction de sql/update.sql et renvoie sa valeur de retour.
// Les champs vides sont transmis comme NULL (valeur laissée inchangée).
function appeler($pdo, $sql, $valeurs) {
    foreach ($valeurs as $i => $v) {
        if ($v === '') { $valeurs[$i] = null; }
    }
    $requete = $pdo->prepare($sql);
    $requete->execute($valeurs);
    return $requete->fetchColumn();
}

// Le nom du bouton soumis identifie l'action ; un refus est affiché via erreur().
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
        // modifier_batterie() renvoie NULL si aucun vélo ne porte cette référence.
        if (appeler($pdo, "SELECT modifier_batterie(?, ?)", [$_POST['reference'], $_POST['niveau']]) === null) {
            $erreur = "aucun vélo n'a la référence " . $_POST['reference'] . ".";
        } else {
            retour("Batterie du vélo " . $_POST['reference'] . " mise à " . $_POST['niveau'] . " %.");
        }
    }
    if (isset($_POST['modifier_adherent'])) {
        if (appeler($pdo, "SELECT modifier_adherent(?, ?, ?, ?)",
                [$_POST['id_adherent'], $_POST['email'], $_POST['telephone'], $_POST['adresse']]) === null) {
            $erreur = "adhérent inconnu.";
        } else {
            retour("Coordonnées de l'adhérent modifiées.");
        }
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

    // ---- Suppression ----
    if (isset($_POST['supprimer_velo'])) {
        $resultat = appeler($pdo, "SELECT supprimer_velo(?)", [$_POST['reference']]);
        retour("Vélo " . $_POST['reference'] . " : $resultat.");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

// Listes des menus déroulants, lues après les actions pour refléter l'état à jour.
$communes  = $pdo->query("SELECT nom_commune FROM commune ORDER BY nom_commune")->fetchAll();
$modeles   = $pdo->query("SELECT id_modele, marque, nom_modele FROM modele ORDER BY marque, nom_modele")->fetchAll();
$stations  = $pdo->query("SELECT id_station, nom_station FROM station ORDER BY nom_station")->fetchAll();
$velos_hs  = $pdo->query("SELECT reference FROM velo WHERE etat = 'hors_service' ORDER BY reference")->fetchAll();

// Vélos et adhérents peuvent être très nombreux : pas de menu déroulant complet.
// Les vélos sont désignés par leur référence (saisie), l'adhérent à modifier est
// d'abord cherché par son nom (20 résultats au plus).
$nom_adh   = trim($_GET['adh'] ?? '');
$adherents = [];
if ($nom_adh !== '') {
    $requete = $pdo->prepare("SELECT id_adherent, nom, prenom, email
                              FROM adherent
                              WHERE nom || ' ' || prenom ILIKE ? OR prenom || ' ' || nom ILIKE ?
                              ORDER BY nom, prenom
                              LIMIT 20");
    $requete->execute(['%' . $nom_adh . '%', '%' . $nom_adh . '%']);
    $adherents = $requete->fetchAll();
}

$titre  = 'Gestion';
$espace = 'admin';
require 'entete.php';
?>

<ul class="sommaire">
    <li><a href="#ajouts">Ajouts : commune, adhérent, station, vélo</a></li>
    <li><a href="#modifs">Modifications : batterie, coordonnées, capacité, hors service</a></li>
    <li><a href="#suppr">Suppression d'un vélo (correction d'une erreur de saisie)</a></li>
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
    Référence du vélo : <input type="text" name="reference" maxlength="10" size="10" required>
    Niveau (%) : <input type="number" name="niveau" min="0" max="100" required>
    <button name="modifier_batterie">Modifier</button>
</form>

<h3 id="coordonnees">Coordonnées d'un adhérent</h3>
<form method="get" action="gestion.php#coordonnees">
    Chercher l'adhérent : <input type="search" name="adh" placeholder="Nom ou prénom"
                                 value="<?php echo h($nom_adh); ?>" required>
    <button>Rechercher</button>
</form>
<?php if ($nom_adh !== '' && count($adherents) == 0) { ?>
    <p>Aucun adhérent trouvé.</p>
<?php } elseif (count($adherents) > 0) { ?>
    <form method="post" action="gestion.php?adh=<?php echo h(urlencode($nom_adh)); ?>#coordonnees">
        Adhérent :
        <select name="id_adherent">
            <?php foreach ($adherents as $a) { ?>
                <option value="<?php echo h($a['id_adherent']); ?>">
                    <?php echo h($a['nom'] . ' ' . $a['prenom'] . ' (' . $a['email'] . ')'); ?>
                </option>
            <?php } ?>
        </select>
        Email : <input type="email" name="email">
        Téléphone : <input type="text" name="telephone">
        Adresse : <input type="text" name="adresse">
        <button name="modifier_adherent">Modifier</button>
    </form>
    <p>Un champ laissé vide reste inchangé.<?php if (count($adherents) == 20) { ?>
        20 premiers résultats : précisez le nom si besoin.<?php } ?></p>
<?php } ?>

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
    Référence du vélo : <input type="text" name="reference" maxlength="10" size="10" required>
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

<!-- ======================= SUPPRESSION ======================= -->
<h2 id="suppr">Supprimer un vélo</h2>
<p>Réservé à la correction d'une erreur de saisie : pour retirer un vélo de la flotte,
utiliser « Mettre hors service ». Les adhérents ne sont pas supprimés : leur adhésion
se résilie depuis la page <a href="adhesions.php">Adhésions</a>.</p>
<form method="post" action="gestion.php">
    Référence du vélo : <input type="text" name="reference" maxlength="10" size="10" required>
    <button name="supprimer_velo" class="danger" onclick="return confirm('Supprimer ce vélo ?');">Supprimer</button>
</form>
<p>Sans historique : supprimé. Avec historique : retiré du service (hors service, sans station).
Refusé s'il est en cours d'utilisation.</p>

<?php require 'pied.php'; ?>
