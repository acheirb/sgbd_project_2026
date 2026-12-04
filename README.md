# Flotte de vélos : projet SGBD 2026

Base de données relationnelle pour gérer une flotte de vélos électriques en libre-service dans une métropole : vélos, stations, adhérents, emprunts et maintenance.

Projet du module SGBD, 2e année informatique. L'énoncé complet se trouve dans [`docs/projet_SGBD_FlotteVelo.pdf`](docs/projet_SGBD_FlotteVelo.pdf).

## Structure

```text
.
├── docs/
│   ├── modelisation/               # MCD (drawio.pdf)
│   └── projet_SGBD_FlotteVelo.pdf  # Énoncé
├── rapport/                        # Rapport et hypothèses retenues
└── sql/
    ├── create.sql                  # Création des tables et contraintes
    ├── drop.sql                    # Suppression des objets de la base
    ├── insert.sql                  # Jeu de données
    ├── consult.sql                 # Requêtes de consultation
    ├── stats.sql                   # Requêtes statistiques
    ├── update.sql                  # Ajouts, suppressions et modifications
    └── demo.sql                    # Démonstration des règles de gestion et des triggers
```

## Prérequis

- PostgreSQL ≥ 14 (`psql` et `createdb` dans le PATH) et un rôle pouvant créer une base
- `make` et PHP ≥ 8 (pour le site web)

## Lancer le projet

```bash
make run DB_USER=postgres DB_PASS=mon_mot_de_passe
```

Cela crée la base `flotte_velos` (drop, create, insert, fonctions de consultation,
statistiques et mises à jour), génère `web/config.php` puis lance le site sur
<http://localhost:8000>.

Pour ne pas retaper les identifiants, créer un fichier `Makefile.local` (ignoré par git) :

```make
DB_USER = postgres
DB_PASS = mon_mot_de_passe
```

Autres variables : `DB_HOST`, `DB_PORT`, `DB_NAME`, `PORT`. Si `DB_PASS` est vide,
`psql` utilise `PGPASSWORD`, `~/.pgpass` ou demande le mot de passe.
Si `web/config.php` existe déjà avec d'anciens identifiants : `make clean`.

Rejouer les tests des règles de gestion : `psql -d flotte_velos -f sql/demo.sql`.
