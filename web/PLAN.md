# Plan du site web

But : des pages simples pour **consulter**, voir des **statistiques** et **modifier** la base.
Pas de mot de passe : sur l'accueil, on choisit un adhérent dans la liste, ou l'administration.

## Pages

```
index.php                  accueil : choisir un adhérent, ou l'espace administration

Espace adhérent (l'adhérent choisi est retenu dans $_SESSION)
├── adherent.php           tableau de bord : adhésion, liens
├── emprunter.php          choisir une station, puis un vélo (bouton "Emprunter")
├── historique.php         historique des emprunts
└── emprunt_en_cours.php   fenêtre en bas à droite, sur toutes les pages de l'adhérent :
                           chronomètre, station d'arrivée, bouton "Rendre le vélo"
                           (pas de page de restitution : rendre = terminer l'emprunt en cours)

Espace administration
├── admin.php              tableau de bord : quelques chiffres et liens
├── consultations.php      les fonctions sans paramètre de consult.sql
├── statistiques.php       les 6 fonctions de stats.sql (champs date et mois)
├── maintenance.php        vélos en maintenance (bouton "Remettre en service") ;
│                          mettre en maintenance : choisir une station, puis un de ses vélos
├── adhesions.php          tous les adhérents, bouton "Renouveler" sur chaque ligne
├── deplacer.php           remplissage des stations + formulaire de déplacement
└── gestion.php            ajouts (commune, adhérent, station, vélo), modifications (batterie,
                           coordonnées, capacité, hors service) et suppressions (adhérent,
                           vélo, station) : un formulaire par fonction de update.sql

Pages communes : stations.php, stations_commune.php, velos_station.php

connexion.php    connexion à la base, session_start(), fonctions h(), retour(), tableau(), erreur()
entete.php       début de chaque page : <head>, CSS, barre de navigation, messages
pied.php         fin de chaque page
style.css        tout le style du site
```

## Règles

- Le SQL reste dans `sql/` : le PHP appelle les fonctions (`SELECT * FROM f(?)`).
- Toujours `prepare` + `execute` avec des `?` pour les valeurs venant d'un formulaire.
- GET pour lire, POST pour modifier.
- Chaque page : la logique PHP en haut, puis
  `$titre = '...'; $espace = 'adherent' | 'admin' | null; require 'entete.php';`,
  le contenu, et `require 'pied.php';`.
- Messages : la page remplit `$message` (succès, en vert) ou `$erreur` (refus d'un trigger,
  en rouge), et `entete.php` les affiche.
- Tout texte venant de la base ou d'un formulaire est écrit avec `h(...)`
  (`<?php echo h($x); ?>`), sinon il pourrait injecter du HTML ou du JavaScript.
- Après une action POST réussie, la page appelle `retour("message")` : le message est gardé
  en session et la page est rechargée en GET (actualiser ne refait pas l'action).
  En cas de refus, on reste sur la page avec `$erreur`.

## Étapes

1. ✅ Pages de base, `tableau()`, `erreur()`, choix adhérent / admin, consultations,
   statistiques, gestion (tout testé, y compris les refus des triggers)
2. ✅ Fondations du style : `style.css`, `entete.php`, `pied.php`, appliqués à toutes les pages ;
   `session_start()` dans `connexion.php`
3. ✅ Découpage adhérent : `adherent.php`, `emprunter.php`, `historique.php`,
   fenêtre `emprunt_en_cours.php` avec chronomètre
4. ✅ Découpage admin : `gestion.php` devient `maintenance.php`, `adhesions.php`,
   `deplacer.php` ; `admin.php` devient un tableau de bord avec quelques chiffres
5. ✅ Finitions : page active dans le menu, badges d'état des vélos
6. ✅ Tests sur une copie de la base
7. ✅ Sécurité et mise à jour : sorties échappées (`h()`), redirection après POST (`retour()`),
   restitution réservée au propriétaire de l'emprunt, nouvelle page `gestion.php`,
   consultations complétées (vélos empruntables, durées, distance entre stations)
   (non testé avec PHP : à vérifier en lançant `make run`)
