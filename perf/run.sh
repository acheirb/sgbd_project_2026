#!/usr/bin/env bash
# Banc d'essai de performance : mesures AVANT / APRÈS les index de performance, à l'échelle n.
#
#   perf/run.sh 100000
#
# Se connecte avec les variables d'environnement PostgreSQL habituelles (PGHOST, PGPORT,
# PGUSER, PGPASSWORD). Crée une base jetable flotte_bench_<n> (supprimée si elle existe).
#
# Pour chaque requête : 6 exécutions, la première (échauffement du cache) est écartée,
# on garde la médiane des 5 suivantes. Une requête interrompue au bout de TIMEOUT secondes
# apparaît avec une durée égale à TIMEOUT x 1000 ms.
#
# Résultats dans perf/resultats/ : mesures_<n>.tsv, plans_avant_<n>.txt, plans_apres_<n>.txt,
# taille_<n>.txt

set -euo pipefail

N=${1:?usage : perf/run.sh NOMBRE_EMPRUNTS}
RUNS=6
TIMEOUT=${TIMEOUT:-20}
DIR=$(cd "$(dirname "$0")/.." && pwd)
OUT=$DIR/perf/resultats
DB=flotte_bench_$N
mkdir -p "$OUT"

P="psql -d $DB -v ON_ERROR_STOP=1 -q"

# mesurer <config> <fichier de requêtes> : ajoute "requête<TAB>config<TAB>médiane en ms"
mesurer() {
    local config=$1 fichier=$2
    {
        echo '\timing on'
        echo "SET statement_timeout = '${TIMEOUT}s';"
        while IFS= read -r ligne; do
            [ -z "$ligne" ] && continue
            local label=${ligne%%@@*} sql=${ligne#*@@}
            for _ in $(seq 1 $RUNS); do
                echo "\\echo @$label"
                echo "SELECT count(*) FROM ($sql) AS q;"
            done
        done < "$fichier"
    } | psql -d "$DB" -q -t -A 2>&1 \
      | awk -v cfg="$config" '
            { sub(/\r$/, "") }   # psql Windows : fins de ligne CRLF
            # chaque exécution est précédée de son étiquette : k repart de 0 quand elle change
            /^@/    { if (substr($0, 2) != label) { label = substr($0, 2); k = 0 } next }
            # psql Windows écrit la virgule décimale selon la langue du système : "13,528 ms"
            /^Time:/ { t = $2; gsub(",", ".", t); k++; if (k > 1) print label "\t" cfg "\t" t }' \
      | sort -t$'\t' -k1,1 -k3,3g \
      | awk -F'\t' '
            { n[$1]++; ligne[$1, n[$1]] = $0 }
            END { for (l in n) { print ligne[l, int((n[l] + 1) / 2)] } }' \
      | sort >> "$OUT/mesures_$N.tsv"
}

echo "== Base $DB : création et chargement"
psql -d postgres -q -c "DROP DATABASE IF EXISTS $DB" -c "CREATE DATABASE $DB"
for f in create insert consult stats update; do
    $P -f "$DIR/sql/$f.sql" > /dev/null
done
$P -v n="$N" -f "$DIR/perf/generer.sql" > /dev/null

: > "$OUT/mesures_$N.tsv"

echo "== AVANT : sans les index de performance"
$P -f "$DIR/perf/index_perf_drop.sql"
$P -c "ANALYZE"
{
    echo "Tables sans index de performance :"
    $P -At -c "SELECT 'emprunt  ' || count(*) || ' lignes, ' || pg_size_pretty(pg_total_relation_size('emprunt')) FROM emprunt"
} > "$OUT/taille_$N.txt"
mesurer avant "$DIR/perf/requetes.txt"
$P -f "$DIR/perf/plans.sql" > "$OUT/plans_avant_$N.txt"

echo "== APRÈS : avec les index de performance"
$P -f "$DIR/perf/index_perf_create.sql"
$P -c "ANALYZE"
{
    echo "Taille des index de performance :"
    $P -At -c "SELECT indexrelname || '  ' || pg_size_pretty(pg_relation_size(indexrelid)) FROM pg_stat_user_indexes WHERE indexrelname LIKE 'idx\_%' ORDER BY indexrelname"
    echo "emprunt avec ses index :"
    $P -At -c "SELECT pg_size_pretty(pg_total_relation_size('emprunt'))"
} >> "$OUT/taille_$N.txt"
mesurer apres "$DIR/perf/requetes.txt"
$P -f "$DIR/perf/plans.sql" > "$OUT/plans_apres_$N.txt"

echo "== Variantes d'écriture (NOT IN / NOT EXISTS / LEFT JOIN ; RANK / sous-requête corrélée)"
mesurer algo "$DIR/perf/requetes_algo.txt"

echo "== Résultats : $OUT/mesures_$N.tsv"
column -t -s$'\t' "$OUT/mesures_$N.tsv"
