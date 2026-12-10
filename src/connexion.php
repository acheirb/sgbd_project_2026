<?php
// Connexion à PostgreSQL et fonctions communes, inclus en tête de chaque page.

// La session conserve l'adhérent sélectionné (id, nom, prénom) et le message
// de confirmation transmis par retour().
session_start();

require 'config.php';

$pdo = new PDO("pgsql:host=$DB_HOST;port=$DB_PORT;dbname=$DB_NAME", $DB_USER, $DB_PASS);

// Toute erreur SQL, y compris un RAISE EXCEPTION de trigger, lève une PDOException.
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

// Lignes renvoyées sous forme de tableaux associatifs (indexés par nom de colonne).
$pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

// Échappe une valeur avant de l'insérer dans le HTML (prévention des injections XSS).
function h($texte) {
    return htmlspecialchars((string) $texte, ENT_QUOTES, 'UTF-8');
}

// Après une action réussie : mémorise le message en session et redirige vers la même
// URL en GET (Post/Redirect/Get), afin qu'un rafraîchissement ne rejoue pas l'action.
// Le message est affiché puis supprimé par entete.php.
function retour($message) {
    $_SESSION['flash'] = $message;
    header('Location: ' . $_SERVER['REQUEST_URI']);
    exit;
}

// Nombre maximal de lignes affichées dans un tableau : au-delà, on invite à utiliser
// la recherche plutôt que d'envoyer toute la table au navigateur.
const LIMITE = 200;

// Exécute la requête $sql en ne gardant que les lignes contenant le texte recherché
// (paramètre GET 'q'), dans n'importe quelle colonne : CAST(t AS TEXT) convertit
// toute la ligne en texte, par exemple « (12,Dupont,Marie,...) ».
// Renvoie au plus LIMITE + 1 lignes (la ligne en trop signale que la liste est tronquée).
function rechercher($pdo, $sql, $params = []) {
    $q   = trim($_GET['q'] ?? '');
    $sql = "SELECT * FROM ($sql) AS t";
    if ($q !== '') {
        $sql .= " WHERE CAST(t AS TEXT) ILIKE ?";
        $params[] = '%' . $q . '%';
    }
    $sql .= " LIMIT " . (LIMITE + 1);
    $requete = $pdo->prepare($sql);
    $requete->execute($params);
    return $requete->fetchAll();
}

// Formulaire de recherche (champ 'q') ; les autres paramètres GET de la page
// (onglet, date...) sont conservés dans des champs cachés.
function champ_recherche() {
    echo "<form method='get' class='recherche'>";
    foreach ($_GET as $nom => $valeur) {
        if ($nom != 'q' && is_string($valeur)) {
            echo "<input type='hidden' name='" . h($nom) . "' value='" . h($valeur) . "'>";
        }
    }
    echo "<input type='search' name='q' placeholder='Rechercher...' value='" . h($_GET['q'] ?? '') . "'>";
    echo "<button>Rechercher</button>";
    if (($_GET['q'] ?? '') !== '') {
        $autres = $_GET;
        unset($autres['q']);
        echo " <a href='?" . h(http_build_query($autres)) . "'>Effacer</a>";
    }
    echo "</form>";
}

// Coupe la liste à LIMITE lignes ; renvoie true si des lignes ont été retirées.
function limiter(&$lignes) {
    if (count($lignes) > LIMITE) {
        $lignes = array_slice($lignes, 0, LIMITE);
        return true;
    }
    return false;
}

// Message affiché sous une liste tronquée.
function note_limite() {
    echo "<p class='note'>Seules les " . LIMITE . " premières lignes sont affichées : "
       . "précisez la recherche pour trouver les autres.</p>";
}

// Affiche un résultat de fetchAll() en tableau HTML (en-têtes = noms des colonnes).
// Les booléens et la colonne 'etat' sont rendus sous forme de pastilles.
// Au-delà de LIMITE lignes, seules les premières sont affichées.
function tableau($lignes) {
    if (count($lignes) == 0) {
        echo "<p>Aucun résultat.</p>";
        return;
    }
    $tronque = limiter($lignes);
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
                $valeur = "<span class='badge oui'>oui</span>";
            } elseif ($valeur === false) {
                $valeur = "<span class='badge non'>non</span>";
            } elseif ($colonne == 'etat') {
                $valeur = "<span class='badge " . h($valeur) . "'>" . h($valeur) . "</span>";
            } else {
                $valeur = h($valeur);
            }
            echo "<td>$valeur</td>";
        }
        echo "</tr>";
    }
    echo "</table>";
    if ($tronque) {
        note_limite();
    }
}

// Extrait d'une PDOException le message du RAISE EXCEPTION, sans le préfixe
// « ERROR: » ni les lignes de contexte (CONTEXT: ...).
function erreur($e) {
    $brut  = $e->errorInfo[2] ?? $e->getMessage();

    // Violation d'une contrainte (et non d'un trigger) : message en français.
    $contraintes = [
        'uq_emprunt_adherent_en_cours' => "Vous avez déjà un emprunt en cours",
        'uq_emprunt_velo_en_cours'     => "Ce vélo fait déjà l'objet d'un emprunt en cours",
        'uq_adherent_email'            => "Cette adresse électronique est déjà utilisée",
        'pk_velo'                      => "Cette référence de vélo existe déjà",
        'ck_velo_batterie'             => "Le niveau de batterie doit être compris entre 0 et 100",
        'ck_station_nb_bornes'         => "Le nombre de bornes doit être strictement positif",
        'ck_intervention_duree'        => "La durée d'intervention doit être strictement positive",
    ];
    foreach ($contraintes as $nom => $message) {
        if (str_contains($brut, '"' . $nom . '"')) {
            return $message;
        }
    }

    $texte = explode("\n", $brut)[0];
    return preg_replace('/^[A-Z]+: +/', '', $texte);
}
