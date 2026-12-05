# Atajos para el entorno Docker de zBooks. `make help` lista los comandos.
DC = docker compose
EXEC = $(DC) exec app

SHELL := /bin/bash

# Las variables de la línea de comandos (c, s, destino, desde, ver) nunca ejecutan nada en
# el PC (#206): make las guarda tal cual, sin expandir un $(shell …) ($(value …)), y las
# recetas las leen como variables de entorno, entre comillas. c se parte en argumentos con
# xargs: comillas simples o dobles para un argumento con espacios (sin escapes dentro), y
# |, ; o * van tal cual. El printf es el de sh: el de algunos sistemas
# responde a --version aunque no sea su primer argumento. Una comilla sin cerrar para
# aquí. RUN_C enseña el comando con los argumentos tal como llegan y lo ejecuta:
# $(call RUN_C,docker compose exec app composer)
override c := $(value c)
override s := $(value s)
override destino := $(value destino)
override desde := $(value desde)
override ver := $(value ver)
export c s destino desde ver
RUN_C = printf '%s' "$$c" | xargs -r sh -c : _ || { echo 'c="…": revisa las comillas' >&2; exit 2; }; \
	args=(); while IFS= read -r -d '' arg; do args+=("$$arg"); done \
		< <(printf '%s' "$$c" | xargs -r sh -c 'printf "%s\0" "$$@"' _); \
	printf '%s' '$(1)'; [ $${\#args[@]} -eq 0 ] || printf ' %q' "$${args[@]}"; echo; \
	$(1) "$${args[@]}"

.DEFAULT_GOAL := help
.PHONY: help setup assets up down restart status build logs queue-restart shell artisan composer test navegador lint format analyse insights check xdebug xdebug-off xdebug-test post-pull migrate fresh front psql analisis descargar-docs panel demo

help: ## Muestra esta ayuda
	@grep -E '^[a-zA-Z_-]+:.*?## ' $(MAKEFILE_LIST) | awk 'BEGIN {FS = ":.*?## "}; {printf "  \033[36m%-15s\033[0m %s\n", $$1, $$2}'

setup: ## Primera instalación: .env, imagen, dependencias, base de datos y front
	@test -f .env || cp .env.example .env
	$(DC) build app
	$(DC) up -d
	$(EXEC) composer install
	@grep -q '^APP_KEY=base64:' .env || $(EXEC) php artisan key:generate
	$(EXEC) php artisan migrate
	$(EXEC) php artisan storage:link
	$(MAKE) assets
	$(MAKE) hooks
	@echo "Listo: http://localhost"

hooks: ## Activa los hooks de Git del repo (.githooks: lint y análisis antes de cada push)
	git config core.hooksPath .githooks

assets: ## Compila el CSS y el JS (sin Vite en marcha)
	$(DC) run --rm --no-deps node sh -c "npm ci && npm run build"

up: ## Arranca el entorno
	$(DC) up -d

down: ## Para el entorno
	$(DC) down

restart: down up ## Reinicia el entorno

status: ## Resumen rápido del entorno: contenedores, web, Xdebug, base de datos, cola, Git y herramientas
	@./scripts/status.sh

build: ## Reconstruye la imagen de la app
	$(DC) build app

logs: ## Muestra los logs (make logs s=app)
	@set -f; echo "$(DC) logs -f --tail=200 $$s"; $(DC) logs -f --tail=200 $$s

queue-restart: ## Reinicia el worker de la cola para que cargue el código nuevo
	$(DC) restart queue

shell: ## Abre una terminal dentro de la app
	$(EXEC) bash

artisan: ## Ejecuta artisan (make artisan c="migrate")
	@$(call RUN_C,$(EXEC) php artisan)

composer: ## Ejecuta composer (make composer c="require foo/bar")
	@$(call RUN_C,$(EXEC) composer)

test: ## Ejecuta los tests (make test c="--filter=portada", varios: c="--filter=A|B")
	@$(call RUN_C,$(EXEC) composer test --)

# Recrean solo app (lo demás no cambia) y reinician nginx, que guarda la IP de app al arrancar
xdebug: ## Enciende Xdebug en la app (depurar con VS Code: ver la guía); lo apaga make xdebug-off
	XDEBUG_MODE=debug $(DC) up -d
	$(DC) restart web

xdebug-off: ## Apaga Xdebug en la app (también lo apaga make up, salvo si está fijado en .env)
	@$(DC) ps --status running -q app | grep -q . || { echo "El entorno está parado: Xdebug ya está apagado"; exit 0; }; \
	XDEBUG_MODE=off $(DC) up -d && $(DC) restart web

xdebug-test: ## Ejecuta tests con Xdebug y para en los puntos de ruptura (make xdebug-test c="--filter=portada")
	$(EXEC) php artisan config:clear
	@$(call RUN_C,$(DC) exec -e XDEBUG_MODE=debug -e XDEBUG_TRIGGER=1 app php vendor/bin/pest)

navegador: ## Tests de navegador (mapas en Chromium); la primera vez descarga Chromium
	@test -x node_modules/.bin/playwright || { echo "Falta Playwright en node_modules: make assets"; exit 1; }
	$(EXEC) npx --no-install playwright install chromium
	@$(call RUN_C,$(EXEC) composer test -- --group=navegador)

lint: ## Comprueba el estilo con Pint
	$(EXEC) composer lint

format: ## Corrige el estilo con Pint
	$(EXEC) composer format

analyse: ## Análisis estático con Larastan
	$(EXEC) composer analyse

insights: ## Puntúa el código con PHP Insights
	$(EXEC) composer insights

check: ## Estilo, análisis, PHP Insights y tests (lo mismo que la CI)
	@./scripts/check.sh

post-pull: ## Tras un git pull: ejecuta lo que haga falta y lo resume (desde=<commit>, ver=1 solo lista)
	@DESDE="$$desde" VER="$$ver" ./scripts/post-pull.sh

migrate: ## Ejecuta las migraciones
	$(EXEC) php artisan migrate

fresh: ## Recrea la base de datos con datos de prueba
	$(EXEC) php artisan migrate:fresh --seed

demo: ## Borra todos los datos y crea la demo de Barcelona: usuarios ficticios, libros, viajes y «Libros cerca» (nunca en producción)
	$(EXEC) php artisan zbooks:demo --fresh

front: ## Arranca Vite en modo desarrollo
	$(DC) --profile front up -d node

psql: ## Abre psql en la base de datos
	$(DC) exec db psql -U $${DB_USERNAME:-zbooks} -d $${DB_DATABASE:-zbooks}

analisis: ## Genera el PDF del análisis funcional en un contenedor temporal (pandoc y Chromium)
	@test -f node_modules/playwright/package.json || { echo "Falta Playwright en node_modules: make assets"; exit 1; }
	@v=$$(sed -n 's/^  "version": "\(.*\)",$$/\1/p' node_modules/playwright/package.json); \
		test -n "$$v" || { echo "No se pudo leer la versión de node_modules/playwright/package.json"; exit 1; }; \
		echo "Imagen del análisis con Playwright $$v (la primera vez descarga más de 1 GB)…"; \
		docker build -q -t zbooks-analisis --build-arg PLAYWRIGHT=$$v scripts/analisis >/dev/null
	docker run --rm --init --user "$$(id -u):$$(id -g)" -e HOME=/tmp -v "$$PWD":/app -w /app zbooks-analisis node scripts/analisis/generar-pdf.mjs

panel: ## Genera el panel del proyecto: tests, base de datos, Actions, rutas, calidad… (storage/app/panel/index.html)
	@./scripts/panel.sh

descargar-docs: ## Baja docs/ de master en GitHub a un zip (destino=<ruta.zip> para elegir dónde)
	@git fetch --quiet origin +master:refs/remotes/origin/master
	@destino="$${destino:-zbooks-docs-$$(date +%F).zip}"; \
	git archive --format=zip --prefix=zbooks-docs/ -o "$$destino" origin/master:docs && \
	echo "✓ $$destino ($$(git log -1 --format='%h, %cs' origin/master -- docs), $$(unzip -l "$$destino" | tail -1 | awk '{print $$2}') ficheros)"
