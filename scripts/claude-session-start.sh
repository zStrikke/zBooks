#!/usr/bin/env bash
# Hook SessionStart de Claude Code (#202): lo que imprime entra en el contexto de
# Claude al empezar cada sesión. Así no hace falta decirle «lee el diario».
cd "$(dirname "$0")/.." || exit 0

echo "## Estado al empezar la sesión"
echo
echo "**Rama:** $(git branch --show-current 2>/dev/null)"
changes=$(git status --short 2>/dev/null | wc -l)
[ "$changes" -gt 0 ] && echo "**Cambios sin commitear:** $changes ficheros"

# PRs abiertas: la regla es una sola a la vez. Si gh no responde, se dice; nunca «ninguna».
if ! open_prs=$(timeout 8 gh pr list --state open --json number,title,headRefName \
    --template '{{range .}}- #{{.number}} {{.title}} ({{.headRefName}}){{"\n"}}{{end}}' 2>/dev/null); then
    echo "**PR abierta:** no se pudo consultar (gh sin red o sin sesión): compruébalo antes de abrir otra"
elif [ -n "$open_prs" ]; then
    echo "**PR abierta (una a la vez: no abras otra):**"
    echo "$open_prs"
else
    echo "**PR abierta:** ninguna"
fi

if [ -z "$(docker compose ps --status running --quiet app 2>/dev/null)" ]; then
    echo "**Entorno:** parado (\`make up\`); sin él no hay tests ni Laravel Boost"
fi

# La última entrada del diario: dónde lo dejamos y el siguiente paso
echo
# (una nota por sesión en docs/proceso/diario/, #322: el nombre empieza por la fecha y el número)
last=$(ls docs/proceso/diario/2*.md 2>/dev/null | sort | tail -n 1)
echo "## Última sesión del diario: ${last:-ninguna}"
echo
[ -n "$last" ] && cat "$last"
