#!/usr/bin/env bash
# Resumen rápido del entorno (#212): contenedores, servicios, datos, Git y herramientas.
# Uso: make status. No cambia nada y no sale a internet; tarda un segundo (algo más si la
# web o Mailpit no contestan: cada una espera como mucho uno).
# ✓ bien · ✗ hay que hacer algo (lo dice entre paréntesis) · · apagado, y no pasa nada.

set -u
cd "$(dirname "$0")/.." || exit 1

if [ -t 1 ]; then
    OK=$'\033[32m'; KO=$'\033[31m'; DIM=$'\033[2m'; BOLD=$'\033[1m'; OFF=$'\033[0m'
else
    OK=''; KO=''; DIM=''; BOLD=''; OFF=''
fi

# Una línea: símbolo (ok, ko, off o un emoji), nombre y texto
line() {
    local mark
    case "$1" in
        ok) mark="${OK}✓${OFF}" ;;
        ko) mark="${KO}✗${OFF}" ;;
        off) mark="${DIM}·${OFF}" ;;
        *) printf '  %s %-13s %s\n' "$1" "$2" "$3"; return ;; # un emoji ocupa dos columnas
    esac
    printf '  %s %-14s %s\n' "$mark" "$2" "$3"
}

# plural 1 fichero → «1 fichero»; plural 3 fichero → «3 ficheros»
plural() { [ "$1" = 1 ] && echo "$1 $2" || echo "$1 ${2}s"; }

section() { printf '\n%s%s%s\n' "$BOLD" "$1" "$OFF"; }

# Variables del .env (sin cargarlo entero: puede tener valores con espacios), sin comillas,
# sin comentario al final y sin el \r de Windows
env_value() {
    sed -n "s/^$1=//p" .env 2>/dev/null | tail -1 | sed -e 's/\r$//' -e 's/[[:space:]]#.*$//' | tr -d "\"'"
}

APP_PORT=$(env_value APP_PORT); APP_PORT=${APP_PORT:-80}
WEB_URL="http://localhost$([ "$APP_PORT" = 80 ] || echo ":$APP_PORT")"
MAILPIT_PORT=$(env_value FORWARD_MAILPIT_UI_PORT); MAILPIT_PORT=${MAILPIT_PORT:-8025}
VITE_PORT=$(env_value VITE_PORT); VITE_PORT=${VITE_PORT:-5173}
DB_USER=$(env_value DB_USERNAME); DB_USER=${DB_USER:-zbooks}
DB_NAME=$(env_value DB_DATABASE); DB_NAME=${DB_NAME:-zbooks}

# servicio|estado|salud|puertos, de todos los servicios (también los parados)
PS=$(docker compose ps -a --format '{{.Service}}|{{.State}}|{{.Health}}|{{.Ports}}' 2>/dev/null)
running() { grep -q "^$1|running|" <<<"$PS"; }
http_code() { curl -s -o /dev/null -m 1 -w '%{http_code}' "$1" 2>/dev/null; }
psql_value() { docker compose exec -T db psql -U "$DB_USER" -d "$DB_NAME" -Atc "$1" 2>/dev/null; }

containers() {
    section "Contenedores"
    local service state health ports text host_ports
    for service in $(docker compose --profile '*' config --services 2>/dev/null | sort); do
        IFS='|' read -r _ state health ports <<<"$(grep "^$service|" <<<"$PS")"
        host_ports=$(grep -oE '0\.0\.0\.0:[0-9]+' <<<"$ports" | sed 's/0\.0\.0\.0//' | paste -sd' ')
        if [ "$state" = running ]; then
            health=${health/unhealthy/enfermo}; health=${health/healthy/sano}; health=${health/starting/arrancando}
            text="en marcha${health:+ · $health}${host_ports:+ · $host_ports}"
            [ "$health" = enfermo ] && line ko "$service" "$text (make logs s=$service)" || line ok "$service" "$text"
        elif [ "$service" = node ]; then
            line off node "parado (make front)"
        else
            state=${state:-exited}
            line ko "$service" "${state/exited/parado} (make up)"
        fi
    done
}

services() {
    section "Servicios"
    local code mode
    code=$(http_code "$WEB_URL/")
    [ "$code" = 200 ] && line ok Web "$WEB_URL" || line ko Web "$WEB_URL responde ${code/000/nada} (make logs s=app)"
    [ "$(http_code "http://localhost:$MAILPIT_PORT/")" = 200 ] && line ok Mailpit "http://localhost:$MAILPIT_PORT" \
        || line ko Mailpit "no responde en http://localhost:$MAILPIT_PORT (make up)"
    running node && line ok Vite "en marcha · http://localhost:$VITE_PORT" || line off Vite "parado (make front)"
    mode=$(docker inspect "$(docker compose ps -q app)" --format '{{range .Config.Env}}{{println .}}{{end}}' 2>/dev/null \
        | sed -n 's/^XDEBUG_MODE=//p')
    if [ -n "$mode" ] && [ "$mode" != off ] && [ -z "$(env_value XDEBUG_MODE)${XDEBUG_MODE:-}" ]; then
        line 🐛 Xdebug "encendido ($mode) · lo apaga make xdebug-off"
    elif [ -n "$mode" ] && [ "$mode" != off ]; then
        line 🐛 Xdebug "encendido ($mode) · fijado en .env o en la terminal: lo apaga make xdebug-off hasta el próximo make up"
    else
        line off Xdebug "apagado (make xdebug)"
    fi
}

# Migraciones de database/migrations que no están en la tabla migrations
pending_migrations() {
    local done_list
    done_list=$(psql_value "select migration from migrations")
    for file in database/migrations/*.php; do
        grep -qxF "$(basename "$file" .php)" <<<"$done_list" || echo "$file"
    done | wc -l
}

database() {
    local pending
    if [ "$(psql_value "select 1")" != 1 ]; then
        line ko "Base de datos" "no conecta (make logs s=db)"
    elif [ "$(psql_value "select to_regclass('migrations') is not null")" != t ]; then
        line ko "Base de datos" "conecta, pero sin migrar (make migrate)"
    else
        pending=$(pending_migrations)
        [ "$pending" -eq 0 ] && line ok "Base de datos" "conecta · migraciones al día" \
            || line ko "Base de datos" "$([ "$pending" = 1 ] && echo "1 migración pendiente" || echo "$pending migraciones pendientes") (make migrate)"
    fi
}

data() {
    section "Datos"
    local failed queued failed_text
    database
    failed=$(psql_value "select count(*) from failed_jobs")
    case "$failed" in
        '') failed_text="fallidos: no se sabe (sin base de datos)" ;;
        0) failed_text="sin fallidos" ;;
        *) failed_text="$(plural "$failed" fallido) (make artisan c=\"queue:failed\")" ;;
    esac
    # Jobs en espera en Redis; «?» si Redis no responde (sin claves es 0)
    if queued=$(docker compose exec -T redis sh -c 'redis-cli ping >/dev/null &&
        for k in $(redis-cli --scan --pattern "*queues:default"); do redis-cli llen "$k"; done' 2>/dev/null); then
        queued=$(awk '{s+=$1} END {print s+0}' <<<"$queued")
    else
        queued='?'
    fi
    if ! running queue; then
        line ko Cola "worker parado (make up) · $queued en espera · $failed_text"
    elif [ "$failed" = 0 ] || [ -z "$failed" ]; then
        line "$([ "$failed" = 0 ] && [ "$queued" != '?' ] && echo ok || echo off)" Cola "worker en marcha · $queued en espera · $failed_text"
    else
        line ko Cola "worker en marcha · $queued en espera · $failed_text"
    fi
}

# Commits por delante y por detrás de la rama remota, según el último fetch (sin red)
sync_text() {
    local upstream ahead behind fetch_head fetched
    upstream=$(git rev-parse --abbrev-ref '@{u}' 2>/dev/null) || upstream=origin/master
    if ! read -r ahead behind < <(git rev-list --left-right --count "HEAD...$upstream" 2>/dev/null); then
        printf 'sin rama remota con la que comparar'
        return
    fi
    fetch_head=$(git rev-parse --git-path FETCH_HEAD)
    if [ -f "$fetch_head" ]; then
        fetched="último fetch hace $(( ($(date +%s) - $(stat -c %Y "$fetch_head")) / 60 )) min"
    else
        fetched="sin fetch todavía"
    fi
    if [ "$ahead" -eq 0 ] && [ "$behind" -eq 0 ]; then
        printf 'al día con %s' "$upstream"
    else
        printf '↑%s ↓%s respecto a %s' "$ahead" "$behind" "$upstream"
    fi
    printf ' %s(%s)%s' "$DIM" "$fetched" "$OFF"
}

git_status() {
    section "Git"
    local changes
    changes=$(git status --porcelain | wc -l)
    if [ "$changes" -eq 0 ]; then
        line ok Rama "$(git branch --show-current) · sin cambios · $(sync_text)"
    else
        line off Rama "$(git branch --show-current) · $(plural "$changes" fichero) con cambios · $(sync_text)"
    fi
    [ "$(git config core.hooksPath)" = .githooks ] && line ok "Hook pre-push" "activo" \
        || line ko "Hook pre-push" "desactivado (make hooks)"
}

tools() {
    section "Herramientas"
    if [ ! -f public/build/manifest.json ]; then
        line ko Assets "sin compilar (make assets)"
    elif [ -n "$(find resources/css resources/js resources/views -newer public/build/manifest.json -type f 2>/dev/null | head -1)" ]; then
        if running node; then
            line off Assets "más viejos que resources/, sin problema con Vite en marcha (make navegador usa el build: make assets)"
        else
            line ko Assets "más viejos que resources/ (make assets, o make front)"
        fi
    else
        line ok Assets "compilados"
    fi
    if ! running app; then
        line off Chromium "no se sabe con el entorno parado"
    elif docker compose exec -T app sh -c 'ls -d /ms-playwright/chromium-*' >/dev/null 2>&1; then
        line ok Chromium "descargado (make navegador)"
    else
        line off Chromium "sin descargar (lo baja make navegador)"
    fi
}

printf '%szBooks · estado del entorno%s %s(%s)%s\n' "$BOLD" "$OFF" "$DIM" "$(date +%H:%M)" "$OFF"
if ! command -v docker >/dev/null || ! docker compose ps >/dev/null 2>&1; then
    section "Contenedores"; line ko Docker "no responde (¿está arrancado? ¿tu usuario está en el grupo docker?)"
elif ! running app; then
    containers
    printf '\n  %sCon el entorno parado no se puede mirar más: make up%s\n' "$DIM" "$OFF"
else
    containers; services; data
fi
git_status
tools
exit 0
