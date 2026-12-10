# Guide rapide pour la soutenance (15 min + 5 min Q&R)

## Répartition conseillée (4 intervenants, 15 min)

| Temps | Slide | Intervenant | Objectif à l'oral |
|---|---|---|---|
| **0:00 – 3:00** | **1 & 2** | Membre 1 | Introduire le contexte (flotte type Bordeaux), montrer les 8 tables, justifier `Emprunt` en entité, la 3FN (`Modele`, `Commune`, GPS éclaté, `Distance` symétrique) et les hypothèses clés (20 %, 2 %/km, adhésion 1 an + résiliation). |
| **3:00 – 5:30** | **3** | Membre 2 | Expliquer la gradation des mécanismes (`CHECK` $\to$ 2 index uniques partiels $\to$ 5 triggers PL/pgSQL). Dérouler à voix haute un `emprunter()` puis un `restituer()`, et insister sur le verrou `FOR UPDATE` + rollback atomique sur la dernière borne. |
| **5:30 – 8:00** | **4** | Membre 3 | Présenter les 37 fonctions SQL en détaillant 3 choix clés (`RANK() OVER`, `COUNT FILTER` + `LEFT JOIN`, `distance_entre` table + Haversine +25 %). Présenter le jeu de données déterministe en dates relatives et la batterie de 40 tests `demo.sql` (`BEGIN ... ROLLBACK`). |
| **8:00 – 10:30** | **5** | Membre 4 | Rappeler la métrique SGBD (pages $|R|$). Expliquer l'intérêt de l'index partiel B+ ($O(1)$ page au lieu de $|E|$), des 8 index secondaires sur FK/dates, et de la poussée de sélection ($\sigma$ avant $\bowtie$) + complexité de `RANK() OVER` et `NOT EXISTS`. |
| **10:30 – 15:00** | **6 + Démo** | Ensemble / pilote | Expliquer le principe de l'interface PHP/PDO (appels directs aux fonctions SQL = source unique de vérité), faire la **démo live** (~3 min 30), puis conclure sur les limites connues et pistes d'évolution (30 s). |

---

## Déroulé de la démo live (~3 min 30)

1. **Adhérent** (ex. Léa Martin, id 1) : montrer le statut d'adhésion, emprunter un vélo disponible $\ge 20\,\%$ $\to$ le bandeau chronomètre apparaît en haut ; restituer le vélo dans une autre station $\to$ montrer la mise à jour du kilométrage et de la batterie ($-2\,\%/\text{km}$).
2. **Refus garanti par la base** : tenter une restitution dans une station pleine (ou emprunt avec adhésion résiliée / batterie $< 20\,\%$) $\to$ montrer que PostgreSQL rejette la requête et que PHP affiche proprement le message d'erreur du trigger.
3. **Administration** : parcourir rapidement le tableau de bord, les **Statistiques** (Top 3 par commune, fréquentation mensuelle), la **Maintenance** ou **Déplacer des vélos** (rééquilibrage atomique).
4. *(Optionnel en terminal si le jury demande)* : lancer `psql -d flotte_velos -f sql/demo.sql`.

---

## Questions fréquentes du jury (5 min Q&R)

1. **Pourquoi `Emprunt` est une entité et pas une association entre `Adherent` et `Velo` ?**
   Parce qu'un même adhérent peut emprunter plusieurs fois le même vélo à des dates différentes, et chaque trajet porte deux clés étrangères vers `Station` (départ obligatoire, arrivée nulle tant que le trajet est en cours).
2. **Pourquoi utiliser des index uniques partiels au lieu d'un trigger pour l'unicité d'emprunt ?**
   Un index unique partiel (`WHERE date_heure_arrivee IS NULL`) est vérifié nativement par le moteur de façon atomique même en concurrence, et n'indexe que les quelques trajets actifs ($\approx 1\,\%$) au lieu de tout l'historique.
3. **Comment gérez-vous deux retours simultanés sur la dernière borne libre ?**
   Dans `trg_velo_capacite`, un `SELECT nb_bornes ... FROM station WHERE id_station = NEW.id_station FOR UPDATE` verrouille la ligne de la station cible ; la deuxième transaction attend la fin de la première, recompte les vélos, lève une exception et déclenche un `ROLLBACK` complet.
4. **Pourquoi avoir ajouté des index secondaires sur les clés étrangères ?**
   PostgreSQL crée automatiquement un index sur les clés primaires et contraintes `UNIQUE`, mais **pas sur les clés étrangères**. Nos 8 index B+ sur `emprunt`, `velo`, `station` et `intervention` évitent les parcours séquentiels sur les jointures et les filtres par période (7/30 j).
5. **Pourquoi `RANK()` plutôt que `ROW_NUMBER()` dans le Top 3 des stations par commune ?**
   `RANK()` conserve les ex æquo au 3e rang au lieu d'en écarter un arbitrairement ; le fenêtrage s'exécute en une passe + tri ($O(|S|\log_n |S|)$) contre une sous-requête corrélée quadratique.
6. **Que se passe-t-il si on supprime un adhérent ou un vélo ?**
   Aucun `ON DELETE CASCADE` n'est présent afin de préserver l'historique statistique : sans historique la ligne est supprimée, sinon l'adhérent est anonymisé (`resilier_adhesion` permet aussi de bloquer l'accès sans anonymiser) et le vélo passe `hors_service`.
7. **Pourquoi `etat` sur `Velo` est-il cité dans les limites connues ?**
   L'état `en_utilisation` est partiellement redondant avec l'existence d'un emprunt ouvert (`date_heure_arrivee IS NULL`). Nos triggers synchronisent les deux en fonctionnement normal, mais un `UPDATE` manuel direct sur `velo` pourrait créer une incohérence.
