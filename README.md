# Flotte de vélos : projet SGBD 2026 - Bordeaux-INP : ENSEIRB-MATMECA

Base de données PostgreSQL pour gérer une flotte de vélos électriques en libre-service dans une métropole : vélos, stations, adhérents, emprunts et maintenance.

Les règles de gestion (disponibilité, batterie, capacité des stations, validité de l'adhésion) sont garanties par la base elle-même, à l'aide de contraintes, d'index et de triggers. Un petit site PHP permet de consulter et de modifier la base.

Projet du module SGBD, 2e année informatique. L'énoncé complet se trouve dans [`docs/projet_SGBD_FlotteVelo.pdf`](docs/projet_SGBD_FlotteVelo.pdf).

## Voir le site en ligne (Professeur Encadrant)

Le site est déployé sur le serveur de l'école : **<https://asafi001.zzz.bordeaux-inp.fr/velos/>**

Aucune installation n'est nécessaire pour un premier aperçu. Choisissez un adhérent dans la liste, ou « Je suis administrateur ».

## Auteurs

Achraf Safi, Reda Hasbi, Anas Rouchdi, Anas Abbarah, . Encadrant : S. Lombardy.

## Fonctionnalités principales

**Base de données**
- Schéma de 8 tables en 3FN, avec des contraintes nommées (`CHECK`, `UNIQUE`, clés étrangères).
- 5 triggers :
  - contrôle des conditions d'emprunt ;
  - mise à jour du vélo au départ et à la restitution (kilométrage, batterie −2 % par km) ;
  - capacité des stations.
- Consultations et statistiques écrites sous forme de fonctions SQL, appelables avec `SELECT * FROM fonction(...)`.
- Mises à jour sans perte d'historique :
  - résiliation d'adhésion plutôt que suppression ;
  - mise hors service d'un vélo ;
  - anonymisation d'un adhérent.
- Jeu de données daté par rapport au jour courant, et 40 scénarios de test dans `demo.sql`.

**Site web** (sans mot de passe : on choisit un adhérent ou l'administration sur l'accueil)
- *Espace adhérent* :
  - état de l'adhésion et résiliation ;
  - emprunt d'un vélo dans une station ;
  - restitution dans un panneau avec chronomètre ;
  - historique des trajets ;
  - stations et recherche par commune.
- *Espace administration* :
  - tableau de bord ;
  - consultations et statistiques ;
  - maintenance des vélos ;
  - gestion des adhésions (renouveler, résilier) ;
  - déplacement de vélos entre stations ;
  - ajout et modification des communes, stations, vélos et adhérents.

## Prérequis

- PostgreSQL ≥ 14, avec `psql` et `createdb` dans le PATH, et un rôle autorisé à créer une base.
- PHP ≥ 8 avec l'extension `pdo_pgsql` (paquet `php-pgsql` sous Debian/Ubuntu).
- `make`.

## Installation et lancement

Pour tout faire en une commande :

```bash
make run DB_USER=postgres DB_PASS=mon_mot_de_passe
```

Cette commande :
1. génère `web/config.php` à partir des variables `DB_*` ;
2. crée la base `flotte_velos` si elle n'existe pas, puis la (re)charge (`drop`, `create`, `insert`, `consult`, `stats`, `update`) ;
3. lance le site sur <http://localhost:8000>.

> ⚠️ `make run` et `make db` **réinitialisent la base** : les modifications faites depuis le site sont perdues. Pour relancer seulement le site, utilisez `make serve`.

### Commandes disponibles

| Commande | Effet |
|---|---|
| `make` | Affiche l'aide. |
| `make run` | Fait `config`, `db` puis `serve`. |
| `make config` | Crée `web/config.php` s'il n'existe pas. |
| `make db` | Recrée la base et recharge les données et les fonctions. |
| `make serve` | Lance le site avec le serveur intégré de PHP. |
| `make clean` | Supprime `web/config.php`. |
| `make db-zzz` / `make deploy` | Charge la base, puis envoie le site sur le serveur de l'école (`zzz.bordeaux-inp.fr`). |

### Variables

| Variable | Défaut |
|---|---|
| `DB_HOST` | `localhost` |
| `DB_PORT` | `5432` |
| `DB_NAME` | `flotte_velos` |
| `DB_USER` | votre login système (`$USER`) |
| `DB_PASS` | vide : `psql` utilise alors `~/.pgpass` ou demande le mot de passe |
| `PORT` | `8000` (port du site) |

Exemple : `make serve PORT=9000`.

`web/config.php` contient le mot de passe et n'est pas versionné. Il n'est créé que s'il n'existe pas encore : après un changement d'identifiants, faites `make clean`, puis `make config`. Vous pouvez aussi le créer à la main en copiant `web/config.example.php`.

### Sans `make`

```bash
createdb flotte_velos
for f in drop create insert consult stats update; do psql -d flotte_velos -f sql/$f.sql; done
cp web/config.example.php web/config.php   # puis renseigner les identifiants
php -S localhost:8000 -t web
```

## Utilisation

- **Site :** ouvrir <http://localhost:8000>, puis choisir un adhérent dans la liste ou « Je suis administrateur ».
- **Fonctions SQL depuis `psql`**, par exemple :

  ```sql
  SELECT * FROM stations_commune('Bordeaux');
  SELECT * FROM classement_stations();
  SELECT * FROM velos_empruntables();
  ```

- **Tests des règles de gestion :** `demo.sql` déroule 40 scénarios. Chacun affiche le résultat attendu puis le résultat obtenu, et est annulé par `ROLLBACK` : la base n'est pas modifiée.

  ```bash
  psql -d flotte_velos -f sql/demo.sql
  ```

- **Après une modification d'un fichier `.sql` de fonctions**, il suffit de le recharger pour que le site utilise la nouvelle version, et les données sont conservées. Par exemple : `psql -d flotte_velos -f sql/consult.sql`.

## Structure du projet

```text
.
├── Makefile                        # Base, configuration, serveur, déploiement
├── docs/
│   ├── modelisation/               # MCD (source draw.io et PDF final)
│   └── projet_SGBD_FlotteVelo.pdf  # Énoncé
├── rapport/                        # Rapport (LaTeX) et hypothèses retenues
├── slides/                         # Support de soutenance
├── sql/
│   ├── create.sql                  # Tables, contraintes, index, triggers
│   ├── drop.sql                    # Suppression des objets de la base
│   ├── insert.sql                  # Jeu de données
│   ├── consult.sql                 # Fonctions de consultation
│   ├── stats.sql                   # Fonctions statistiques
│   ├── update.sql                  # Ajouts, modifications, résiliation, suppressions
│   └── demo.sql                    # Scénarios de test des règles et des triggers
└── web/
    ├── index.php                   # Accueil : choix adhérent / administration
    ├── adherent.php, emprunter.php, historique.php, emprunt_en_cours.php
    │                               # Espace adhérent
    ├── admin.php, consultations.php, statistiques.php, maintenance.php,
    │   adhesions.php, deplacer.php, gestion.php
    │                               # Espace administration
    ├── stations.php, velos_station.php, stations_commune.php
    │                               # Pages communes
    ├── connexion.php, entete.php, pied.php, style.css
    │                               # Connexion PDO, mise en page, style
    └── config.example.php          # Modèle de configuration
```