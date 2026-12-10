# Makefile : lancer le site web de la flotte de vélos
#
#   make            -> affiche l'aide
#   make run        -> config + base + serveur web (tout en un)
#
#   make deploy     -> envoie le site sur zzz (https://LOGIN.zzz.bordeaux-inp.fr/velos/)
#
# Variables modifiables :  make run DB_USER=moi DB_PASS=secret PORT=9000

DB_HOST ?= localhost
DB_PORT ?= 5432
DB_NAME ?= flotte_velos
DB_USER ?= $(USER)
DB_PASS ?=
PORT    ?= 8000

# Déploiement sur zzz (TD PHP : fichiers dans data/www, lisibles par tous)
ZZZ_USER ?= $(USER)
ZZZ_HOST ?= zzz.bordeaux-inp.fr
ZZZ_DIR  ?= velos

export PGHOST     = $(DB_HOST)
export PGPORT     = $(DB_PORT)
export PGUSER     = $(DB_USER)
export PGPASSWORD = $(DB_PASS)

PSQL = psql -v ON_ERROR_STOP=1 -q -d $(DB_NAME)

.PHONY: help run config createdb db reset serve clean deploy db-zzz report

help:
	@echo "make run      : config + base + serveur web"
	@echo "make config   : crée src/config.php à partir des variables DB_*"
	@echo "make createdb : crée la base $(DB_NAME) si elle n'existe pas"
	@echo "make db       : drop + create + insert + fonctions (consult, stats, update)"
	@echo "make serve    : lance le site sur http://localhost:$(PORT)"
	@echo "make clean    : supprime src/config.php et les fichiers de compilation du rapport"
	@echo "make db-zzz   : (re)charge la base $(USER) sur $(ZZZ_HOST)"
	@echo "make deploy   : envoie src/ sur $(ZZZ_HOST) dans data/www/$(ZZZ_DIR)"
	@echo "make report   : compile le rapport (rapport/rapport.pdf)"

run: config db serve

config: src/config.php

src/config.php:
	@printf "<?php\n\$$DB_HOST = '%s';\n\$$DB_PORT = '%s';\n\$$DB_NAME = '%s';\n\$$DB_USER = '%s';\n\$$DB_PASS = '%s';\n" \
		"$(DB_HOST)" "$(DB_PORT)" "$(DB_NAME)" "$(DB_USER)" "$(DB_PASS)" > $@
	@echo "src/config.php créé (modifiez-le ou faites 'make clean' pour le régénérer)"

createdb:
	@psql -d postgres -tAc "SELECT 1 FROM pg_database WHERE datname='$(DB_NAME)'" | grep -q 1 \
		|| createdb $(DB_NAME)

db: createdb
	$(PSQL) -f sql/drop.sql
	$(PSQL) -f sql/create.sql
	$(PSQL) -f sql/insert.sql
	$(PSQL) -f sql/consult.sql
	$(PSQL) -f sql/stats.sql
	$(PSQL) -f sql/update.sql

reset: db

serve: config
	@echo "Site : http://localhost:$(PORT)  (Ctrl+C pour arrêter)"
	php -S localhost:$(PORT) -t src

clean:
	cd rapport && latexmk -c rapport.tex

# Base utilisée par le site sur zzz : base <login> sur zzz
db-zzz:
	$(MAKE) db DB_HOST=$(ZZZ_HOST) DB_NAME=$(ZZZ_USER) DB_USER=$(ZZZ_USER)

# Envoi du site par sftp (mot de passe zzz demandé)
# config.php doit pointer vers host=localhost, dbname=<login> (comme connect_pg.php du TD)
deploy: config
	chmod 644 src/*
	printf '%s\n' \
		'-mkdir data/www' \
		'-mkdir data/www/$(ZZZ_DIR)' \
		'cd data/www/$(ZZZ_DIR)' \
		'lcd src' \
		'put -p *.php' \
		'put -p *.css' \
		'chmod 644 *' \
		'ls -l' \
	| sftp $(ZZZ_USER)@$(ZZZ_HOST)
	@echo "Site : https://$(ZZZ_USER).zzz.bordeaux-inp.fr/$(ZZZ_DIR)/"

# Rapport : latexmk enchaîne les compilations nécessaires (table des matières, références)
report:
	cd rapport && latexmk -pdf -interaction=nonstopmode -halt-on-error rapport.tex
