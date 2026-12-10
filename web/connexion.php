<?php
// connexion.php : se connecte à la base PostgreSQL.
// Les autres pages font  require 'connexion.php';  pour avoir la variable $pdo.

// La session garde l'adhérent choisi d'une page à l'autre ($_SESSION['id_adherent']...).
// session_start() doit être appelé avant tout affichage : c'est le cas ici, car chaque
// page commence par require 'connexion.php'.
session_start();

// On récupère les identifiants ($DB_HOST, $DB_NAME, ...) écrits dans config.php
require 'config.php';

// $pdo est notre "lien" avec la base : on s'en sert pour envoyer des requêtes SQL.
$pdo = new PDO("pgsql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME", $DB_USER, $DB_PASS);

// Si une requête SQL est fausse, PHP affiche l'erreur au lieu de rien dire.
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Les lignes lues sont des tableaux indexés par le nom des colonnes : $ligne['reference'].
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);


// Protège un texte avant de l'écrire dans la page HTML : "<" devient "&lt;", etc.
// À utiliser sur TOUT ce qui vient de la base ou d'un formulaire (sinon un nom comme
// "<script>..." serait exécuté par le navigateur).
function h($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Après une action réussie : on garde le message en session puis on recharge la page
// (même adresse, en GET). Ainsi, actualiser la page ne refait pas l'action.
// entete.php affiche ce message puis l'oublie.
function retour($message) {
    $_SESSION['flash'] = $message;
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// Affiche le résultat d'une requête (le tableau renvoyé par fetchAll) en tableau HTML.
// Les en-têtes sont les noms des colonnes de la requête.
function tableau($lignes) {
    if (count($lignes) == 0) {
        echo "<p>Aucun résultat.</p>";
        return;
    }
    echo "<table>";
    echo "<tr>";
    foreach (array_keys($lignes[0]) as $colonne) {
        echo "<th>" . h($colonne) . "</th>";
    }
    echo "</tr>";
    foreach ($lignes as $ligne) {
        echo "<tr>";
        foreach ($ligne as $colonne => $valeur) {
            if ($valeur === true) {
                // Les booléens (true / false) deviennent des pastilles colorées "oui" / "non"
                $valeur = "<span class='badge oui'>oui</span>";
            } elseif ($valeur === false) {
                $valeur = "<span class='badge non'>non</span>";
            } elseif ($colonne == 'etat') {
                // L'état d'un vélo devient une pastille colorée (classe CSS = l'état)
                $valeur = "<span class='badge " . h($valeur) . "'>" . h($valeur) . "</span>";
            } else {
                $valeur = h($valeur);
            }
            echo "<td>$valeur</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
}

// Quand un trigger refuse une action (RAISE EXCEPTION), PDO lance une PDOException.
// Son texte ressemble à "ERROR:  Le vélo V0001 n'est pas disponible\nCONTEXT: ..." :
// on garde seulement le message, pour l'afficher sur la page.
function erreur($e) {
    $brut  = $e->errorInfo[2] ?? $e->getMessage();
    $texte = explode("\n", $brut)[0];
    return preg_replace('/^[A-Z]+: +/', '', $texte);
}
