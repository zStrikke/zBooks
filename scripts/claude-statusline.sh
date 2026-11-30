#!/usr/bin/env bash
# Barra de estado de Claude Code (#202): modelo · rama · PR abierta · entorno.
# Claude Code la refresca a menudo: la PR se consulta a GitHub como mucho cada minuto.
cd "$(dirname "$0")/.." || exit 0

modelo=$(jq -r '.model.display_name // empty' 2>/dev/null)
rama=$(git branch --show-current 2>/dev/null)

cache="${TMPDIR:-/tmp}/zbooks-statusline-pr"
if [ ! -f "$cache" ] || [ -n "$(find "$cache" -mmin +1 2>/dev/null)" ]; then
    timeout 5 gh pr list --state open --json number \
        --template '{{range .}}#{{.number}} {{end}}' > "$cache" 2>/dev/null || true
fi
pr=$(tr -d '\n' < "$cache" 2>/dev/null | sed 's/ $//')

if [ -n "$(docker compose ps --status running --quiet app 2>/dev/null)" ]; then
    entorno="entorno ✓"
else
    entorno="entorno parado"
fi

printf '%s · %s · %s · %s' "${modelo:-Claude}" "${rama:-?}" "${pr:+PR $pr}${pr:-sin PR abierta}" "$entorno"
