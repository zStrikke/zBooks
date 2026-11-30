#!/usr/bin/env bash
# Barra de estado de Claude Code (#202): modelo · rama · PR abierta · entorno (· xdebug, #210).
# Claude Code la refresca a menudo: la PR se consulta a GitHub como mucho cada minuto.
cd "$(dirname "$0")/.." || exit 0

model=$(jq -r '.model.display_name // empty' 2>/dev/null)
branch=$(git branch --show-current 2>/dev/null)

# La caché solo se sustituye si gh responde: sin red o sin sesión se queda la anterior,
# y si nunca respondió se dice «PR ?», no «sin PR abierta».
cache="${TMPDIR:-/tmp}/zbooks-statusline-pr"
if [ ! -f "$cache" ] || [ -n "$(find "$cache" -mmin +1 2>/dev/null)" ]; then
    tmp=$(mktemp)
    if timeout 5 gh pr list --state open --json number \
        --template '{{range .}}#{{.number}} {{end}}' > "$tmp" 2>/dev/null; then
        mv "$tmp" "$cache"
    else
        rm -f "$tmp"
    fi
fi

if [ ! -f "$cache" ]; then
    pr_text="PR ?"
elif [ -s "$cache" ]; then
    pr_text="PR $(sed 's/ $//' "$cache")"
else
    pr_text="sin PR abierta"
fi

app_id=$(docker compose ps --status running --quiet app 2>/dev/null)
if [ -n "$app_id" ]; then
    env_text="entorno ✓"
    # Xdebug encendido (make xdebug): se lee del contenedor sin entrar en él
    xdebug=$(docker inspect "$app_id" --format '{{range .Config.Env}}{{println .}}{{end}}' 2>/dev/null \
        | sed -n 's/^XDEBUG_MODE=//p')
    [ -n "$xdebug" ] && [ "$xdebug" != off ] && env_text="$env_text · xdebug $xdebug"
else
    env_text="entorno parado"
fi

printf '%s · %s · %s · %s' "${model:-Claude}" "${branch:-?}" "$pr_text" "$env_text"
