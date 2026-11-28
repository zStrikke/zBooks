#!/usr/bin/env bash
# Panel del proyecto (#115): ejecuta los tests y PHP Insights, apunta la
# actividad de git y genera storage/app/panel/index.html.
# Uso: make panel
#
# Los tests van en su propio proceso, como en make test: lanzados desde el
# comando de artisan heredarían el .env de desarrollo.

set -u
EXEC="docker compose exec -T app"
DIR="storage/app/panel"

if [ -t 1 ]; then OK=$'\033[32m'; KO=$'\033[31m'; DIM=$'\033[2m'; OFF=$'\033[0m'; else OK=''; KO=''; DIM=''; OFF=''; fi

mkdir -p "$DIR"

paso() { printf '%s %s' "→" "$1"; }
hecho() { echo " ${OK}✓${OFF}"; }
aviso() { echo " ${KO}✗${OFF} ${DIM}$1${OFF}"; }

paso "Actividad de git"
if git log --format=%cs > "$DIR/git-log.txt" 2>/dev/null; then hecho; else rm -f "$DIR/git-log.txt"; aviso "sin git: el panel no tendrá commits"; fi

paso "Tests"
$EXEC php artisan config:clear >/dev/null 2>&1
if $EXEC php artisan test --log-junit "$DIR/junit.xml" >/dev/null 2>&1; then hecho; else aviso "hay tests que fallan: el panel los marca"; fi
$EXEC php artisan test --group=critico --log-junit "$DIR/junit-critico.xml" >/dev/null 2>&1

paso "PHP Insights"
if $EXEC sh -c "php artisan insights --no-interaction --format=json > $DIR/insights.json 2>/dev/null"; then hecho; else aviso "PHP Insights avisa de algo: míralo en la pestaña Calidad"; fi

paso "Panel"
echo
# Sin vistas compiladas viejas: el panel se pinta siempre con la plantilla actual
$EXEC php artisan view:clear >/dev/null 2>&1
$EXEC php artisan zbooks:panel
