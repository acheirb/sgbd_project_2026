<?php
require 'connexion.php';

// Déplacement. Si la station d'arrivée n'a pas assez de place, le trigger refuse.
try {
    if (isset($_POST['deplacer'])) {
        $requete = $pdo->prepare("SELECT deplacer_velos(?, ?, ?)");
        $requete->execute([$_POST['depart'], $_POST['arrivee'], $_POST['nb']]);
        retour($requete->fetchColumn() . " vélo(s) déplacé(s).");
    }
} catch (PDOException $e) {
    $erreur = erreur($e);
}

// Le remplissage de chaque station, pour choisir d'où vers où déplacer.
// COUNT(...) FILTER (WHERE ...) : compte seulement les lignes qui vérifient la condition.
$remplissage = $pdo->query("
    SELECT s.nom_station AS station, s.nb_bornes AS bornes,
           COUNT(v.reference) AS velos,
           COUNT(v.reference) FILTER (WHERE v.etat = 'disponible') AS disponibles,
           s.nb_bornes - COUNT(v.reference) AS places_libres
    FROM station s
    LEFT JOIN velo v ON v.id_station = s.id_station
    GROUP BY s.id_station, s.nom_station, s.nb_bornes
    ORDER BY s.nom_station")->fetchAll();

$stations = $pdo->query("SELECT id_station, nom_station FROM station ORDER BY nom_station")->fetchAll();

$titre  = 'Déplacer des vélos';
$espace = 'admin';
require 'entete.php';
?>

<form method="post" action="deplacer.php">
    De :
    <select name="depart">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo h($s['id_station']); ?>"><?php echo h($s['nom_station']); ?></option>
        <?php } ?>
    </select>
    vers :
    <select name="arrivee">
        <?php foreach ($stations as $s) { ?>
            <option value="<?php echo h($s['id_station']); ?>"><?php echo h($s['nom_station']); ?></option>
        <?php } ?>
    </select>
    Nombre : <input type="number" name="nb" min="1" value="1" required>
    <button name="deplacer">Déplacer</button>
</form>
<p>Les vélos disponibles les mieux chargés partent en premier.</p>

<h2>Remplissage des stations</h2>
<?php tableau($remplissage); ?>

<?php require 'pied.php'; ?>
