<?php
// emprunt_en_cours.php : la petite fenêtre en bas à droite, incluse par entete.php sur
// les pages de l'adhérent. Elle n'apparaît que s'il a un vélo en cours d'emprunt.
// Rendre le vélo = terminer cet emprunt : le formulaire est traité par adherent.php.
//
// (Ce fichier est inclus dans d'autres pages : ses variables commencent par $panneau_
//  pour ne pas écraser celles de la page.)

// "secondes" = temps écoulé depuis le départ, calculé par PostgreSQL
$requete = $pdo->prepare("
    SELECT e.reference, s.nom_station,
           CAST(EXTRACT(EPOCH FROM LOCALTIMESTAMP - e.date_heure_depart) AS INTEGER) AS secondes
    FROM emprunt e
    JOIN station s ON s.id_station = e.id_station_depart
    WHERE e.id_adherent = ? AND e.date_heure_arrivee IS NULL");
$requete->execute([$_SESSION['id_adherent']]);
$panneau_emprunts = $requete->fetchAll();

$panneau_stations = $pdo->query("SELECT id_station, nom_station FROM station ORDER BY nom_station")->fetchAll();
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
                        <option value="<?php echo h($s['id_station']); ?>"><?php echo h($s['nom_station']); ?></option>
                    <?php } ?>
                </select>
                <button name="restituer">Rendre le vélo</button>
            </form>
        </div>
    <?php } ?>
</div>

<script>
// Le chronomètre : on part du nombre de secondes donné par PostgreSQL
// et on ajoute 1 chaque seconde.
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

    afficher();                    // tout de suite...
    setInterval(afficher, 1000);   // ...puis toutes les secondes
});
</script>
<?php } ?>
