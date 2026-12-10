# Mesures de performance : avant / après les index

Résultats du banc d'essai `perf/run.sh` (voir le protocole ci-dessous). Les durées sont en
**millisecondes**, médiane de 5 exécutions après une exécution d'échauffement.
Données brutes : `perf/resultats/mesures_<n>.tsv`, plans : `perf/resultats/plans_*_<n>.txt`.

## Protocole

| | |
|---|---|
| Matériel | Intel Core i5-12500H (16 threads), 16 Go de RAM, Windows 11 |
| SGBD | PostgreSQL 18.6, configuration par défaut (`work_mem` = 4 Mo, `shared_buffers` = 128 Mo) |
| Données | base du projet (`create.sql` + `insert.sql`) + `perf/generer.sql` : **n emprunts** terminés sur 365 jours, n/20 adhérents, n/100 vélos, n/20 interventions ; 40 stations. Générées avec `setseed`, donc reproductibles. Répartition **uniforme**. |
| Échelles | n = 10 000, 100 000, 1 000 000 |
| « Avant » | `perf/index_perf_drop.sql` : on retire les 8 index `idx_*` de `create.sql`. Les clés primaires et les index uniques partiels `uq_emprunt_*` (règles de gestion) restent. |
| « Après » | `perf/index_perf_create.sql` : les 8 index, puis `ANALYZE`. |
| Requêtes | les fonctions SQL du projet, appelées par `SELECT count(*) FROM (SELECT * FROM f(...)) q` |
| Limite | une requête est interrompue après 20 s (`statement_timeout`) |

Reproduire : `PGPORT=... PGUSER=... perf/run.sh 100000`.

**Précautions de lecture.**
- Toutes les pages sont en cache (`shared hit` dans les plans, aucun `read`) : on mesure le
  coût de calcul et d'accès mémoire, pas les lectures disque. Sur disque, l'écart serait plus
  grand.
- Les durées inférieures à ~1 ms sont dans le bruit de mesure : « ≈ égal » ne signifie pas
  « identique ».
- Une seule machine, une seule série de données uniformes.
- Le coût des index à l'écriture (insertion d'emprunts) n'a **pas** été mesuré.

## Effet des index

Gain = durée avant / durée après.

### 10 000 emprunts

| Requête | Avant | Après | Gain |
|---|---:|---:|---|
| `historique_adherent` | 2.53 | 1.56 | x 2 |
| `velos_station` | 0.66 | 0.88 | ≈ égal |
| `stations_commune` | 0.97 | 1.01 | ≈ égal |
| `velos_en_cours` | 0.47 | 0.40 | ≈ égal |
| `velos_jamais_empruntes` | 3.88 | 1.01 | x 4 |
| `adherents_multi_velos_jour` | 22.2 | 22.8 | ≈ égal |
| `nb_total_emprunts` | 21.7 | 23.6 | ≈ égal |
| `distances_semaine` | 7.47 | 1.36 | x 5 |
| `utilisation_velos` | 2.99 | 0.86 | x 3 |
| `frequentation_stations` | 140 | 1.93 | x 72 |
| `classement_stations` | 5.49 | 0.85 | x 6 |
| `stats_maintenance` | 1.35 | 0.95 | ≈ égal |

### 100 000 emprunts

| Requête | Avant | Après | Gain |
|---|---:|---:|---|
| `historique_adherent` | 24.4 | 2.36 | x 10 |
| `velos_station` | 0.96 | 0.77 | ≈ égal |
| `stations_commune` | 1.09 | 1.06 | ≈ égal |
| `velos_en_cours` | 0.47 | 0.47 | ≈ égal |
| `velos_jamais_empruntes` | 28.6 | 3.90 | x 7 |
| `adherents_multi_velos_jour` | 319 | 276 | ≈ égal |
| `nb_total_emprunts` | 262 | 346 | ≈ égal |
| `distances_semaine` | 67.0 | 1.84 | x 36 |
| `utilisation_velos` | 30.0 | 1.71 | x 18 |
| `frequentation_stations` | 1270 | 3.95 | x 321 |
| `classement_stations` | 36.7 | 1.42 | x 26 |
| `stats_maintenance` | 5.82 | 6.58 | ≈ égal |

### 1 000 000 emprunts

| Requête | Avant | Après | Gain |
|---|---:|---:|---|
| `historique_adherent` | 55.8 | 4.16 | x 13 |
| `velos_station` | 0.88 | 0.33 | x 3 (sous 1 ms : bruit probable) |
| `stations_commune` | 0.90 | 0.54 | x 2 (sous 1 ms : bruit probable) |
| `velos_en_cours` | 0.11 | 0.17 | ≈ égal (sous 1 ms) |
| `velos_jamais_empruntes` | 155 | 14.9 | x 10 |
| `adherents_multi_velos_jour` | 1602 | 1298 | ≈ égal |
| `nb_total_emprunts` | 1465 | 1252 | ≈ égal |
| `distances_semaine` | 133 | 0.77 | x 172 |
| `utilisation_velos` | 70.2 | 1.83 | x 38 |
| `frequentation_stations` | 5884 | 0.67 | x 8848 |
| `classement_stations` | 64.0 | 0.48 | x 134 |
| `stats_maintenance` | 24.8 | 21.4 | ≈ égal |

### Pages lues (1 000 000 emprunts, `EXPLAIN (ANALYZE, BUFFERS)`)

Mesure en pages, comme le cours : pages touchées par la requête.

| Requête (écrite à plat) | Avant | Après | Plan « après » |
|---|---:|---:|---|
| P1. Historique d'un adhérent | 11 103 | 742 | Bitmap Index Scan sur `idx_emprunt_adherent` |
| P2. Distances d'une semaine | 10 390 | 101 | Index Scan sur `idx_emprunt_depart` |
| P3. Départs d'une station sur 30 jours | 10 314 | 4 | Index Only Scan sur `idx_emprunt_station_depart` |

Sans index, ces trois requêtes parcourent toute la table `emprunt` (≈ 10 300 pages, balayage
séquentiel parallèle). Avec, elles ne lisent que les pages utiles.

### Coût des index

À 1 000 000 d'emprunts, les 8 index occupent environ 36 Mo : la table `emprunt` passe de
102 Mo à 138 Mo (+ 35 %).

| Index | Taille |
|---|---:|
| `idx_emprunt_adherent` | 8,3 Mo |
| `idx_emprunt_reference` | 7,2 Mo |
| `idx_emprunt_station_arrivee` | 7,2 Mo |
| `idx_emprunt_station_depart` | 6,9 Mo |
| `idx_emprunt_depart` | 6,8 Mo |
| `idx_intervention_velo` | 1,6 Mo |
| `idx_velo_station_etat` | 88 ko |
| `idx_station_commune` | 16 ko |

## Ce que les index n'améliorent pas

- **`nb_total_emprunts` et `adherents_multi_velos_jour`** : elles agrègent toute la table
  `emprunt` (aucun filtre sélectif), donc aucun index ne peut éviter de la lire. Les écarts
  observés (± 20 %) ne sont pas significatifs.
- **`stats_maintenance`** : le filtre « dernière année » retient la majorité des interventions
  générées (400 jours de dispersion), donc le balayage séquentiel reste aussi bon.
- **`stations_commune`, `velos_station`, `velos_en_cours`** : tables petites (40 stations) ou
  déjà servies par l'index unique partiel ; tout se joue sous la milliseconde.
- **`idx_station_commune` et `idx_velo_station_etat`** : aucune mesure ne démontre leur utilité
  sur ces volumes (40 stations, ~10 000 vélos). Ils sont conservés, mais leur gain n'est pas
  établi ici ; ils sont les premiers candidats à la suppression.

## Variantes d'écriture

Mesurées en configuration « après » (index présents).

| Requête | 10 000 | 100 000 | 1 000 000 |
|---|---:|---:|---:|
| vélos jamais empruntés, `NOT EXISTS` | 1.51 | 4.28 | 29.6 |
| vélos jamais empruntés, `LEFT JOIN ... IS NULL` | 4.01 | 34.0 | 87.9 |
| vélos jamais empruntés, `NOT IN` | 4.36 | 31.8 | **≥ 20 000 (interrompu)** |
| Top 3 par commune, `RANK() OVER (PARTITION BY ...)` | 0.91 | 1.31 | 0.47 |
| Top 3 par commune, sous-requête corrélée | 2.18 | 3.17 | 0.89 |

- **`NOT IN`** : à 1 000 000 de lignes, la requête n'a pas terminé en 20 s. Le plan
  (`EXPLAIN`) montre un sous-plan *non haché* : la liste des références (1 000 000 de lignes)
  dépasse `work_mem` (4 Mo), donc chaque vélo (10 086) reparcourt la liste matérialisée. Le
  coût passe de linéaire à quasi quadratique. `NOT EXISTS` reste à 30 ms. C'est le choix
  retenu pour `velos_jamais_empruntes`.
- **`RANK()` contre sous-requête corrélée** : `RANK()` est 1,5 à 2 fois plus rapide, mais les
  deux restent sous 3 ms. Avec 40 stations, la partie quadratique en nombre de stations est
  négligeable : l'avantage théorique ($O(|S| \log |S|)$ contre $O(|S|^2)$) ne se voit pas à
  cette taille. Le rapport doit le dire ainsi, sans présenter un gain mesuré qui n'existe pas.

## Pistes d'amélioration constatées (non réalisées)

1. **Index sur `adherent(nom, prenom)`**, ou recherche par `id_adherent`. Dans P1 « après »,
   715 des 742 pages lues viennent du balayage séquentiel de la table `adherent` (50 000
   lignes), et seulement une trentaine de `emprunt`. Cela rejoint la limite « Homonymes » du rapport.
2. **Réécrire `frequentation_stations` avec un seul `GROUP BY`.** La fonction fait deux
   sous-requêtes corrélées par station : sans index, cela représente 80 balayages complets de
   `emprunt` (d'où 5,9 s à 1 000 000). Le gain « x 8848 » mesuré ci-dessus tient donc autant à
   l'écriture de la requête qu'à l'index. Une version à agrégation unique serait robuste même
   sans index.
3. **Mesurer le coût des index à l'écriture** (insertion d'emprunts) pour compléter le
   bilan avantages / coûts.
