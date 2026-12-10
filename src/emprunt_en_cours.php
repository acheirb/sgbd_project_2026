<?php
// Panneau des emprunts en cours de l'adhérent, inclus par entete.php : durée écoulée,
// choix de la station d'arrivée et restitution (traitée par adherent.php).
// Variables préfixées par $panneau_ pour ne pas écraser celles de la page hôte.

// Durée calculée par PostgreSQL : indépendante de l'horloge et du fuseau du navigateur.
$requete = $pdo->prepare("
    SELECT e.reference, s.nom_station,
           CAST(EXTRACT(EPOCH FROM LOCALTIMESTAMP - e.date_heure_depart) AS INTEGER) AS secondes
    FROM emprunt e
    JOIN station s ON s.id_station = e.id_station_depart
    WHERE e.id_adherent = ? AND e.date_heure_arrivee IS NULL");
$requete->execute([$_SESSION['id_adherent']]);
$panneau_emprunts = $requete->fetchAll();

// Places libres par station : une station pleine ne peut pas être choisie à l'arrivée.
$panneau_stations = $pdo->query("
    SELECT s.id_station, s.nom_station, s.nb_bornes - COUNT(v.reference) AS places
    FROM station s
    LEFT JOIN velo v ON v.id_station = s.id_station
    GROUP BY s.id_station, s.nom_station, s.nb_bornes
    ORDER BY s.nom_station")->fetchAll();
?>

<?php if (count($panneau_emprunts) > 0) { ?>
<div class="emprunts">
    <?php foreach ($panneau_emprunts as $e) { ?>
        <div class="emprunt">
            <b>Vélo <?php echo h($e['reference']); ?></b>, parti de <?php echo h($e['nom_station']); ?>
            <div class="chrono" data-secondes="<?php echo h($e['secondes']); ?>"></div>

            <form method="post" action="adherent.php">
                <input type="hidden" name="reference" value="<?php echo h($e['reference']); ?>">
                Arrivée :
                <select name="station">
                    <?php foreach ($panneau_stations as $s) { ?>
                        <option value="<?php echo h($s['id_station']); ?>" <?php if ($s['places'] <= 0) { echo 'disabled'; } ?>>
                            <?php echo h($s['nom_station']); ?>
                            (<?php echo $s['places'] <= 0 ? 'pleine' : h($s['places']) . ' places'; ?>)
                        </option>
                    <?php } ?>
                </select>
                <button name="restituer">Rendre le vélo</button>
            </form>
        </div>
    <?php } ?>
</div>

<script>
// Chronomètre : incrémente chaque seconde la durée initiale fournie par le serveur.
document.querySelectorAll('.chrono').forEach(function (chrono) {
    let s = parseInt(chrono.dataset.secondes);

    function afficher() {
        const jours    = Math.floor(s / 86400);
        const heures   = Math.floor(s % 86400 / 3600);
        const minutes  = Math.floor(s % 3600 / 60);
        const secondes = s % 60;
        let texte = String(heures).padStart(2, '0') + ':'
                  + String(minutes).padStart(2, '0') + ':'
                  + String(secondes).padStart(2, '0');
        if (jours > 0) {
            texte = jours + ' j ' + texte;
        }
        chrono.textContent = texte;
        s++;
    }

    afficher();
    setInterval(afficher, 1000);
});
</script>
<?php } ?>
