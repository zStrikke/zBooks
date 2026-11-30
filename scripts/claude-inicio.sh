#!/usr/bin/env bash
# Hook SessionStart de Claude Code (#202): lo que imprime entra en el contexto de
# Claude al empezar cada sesión. Así no hace falta decirle «lee el diario».
cd "$(dirname "$0")/.." || exit 0

echo "## Estado al empezar la sesión"
echo
echo "**Rama:** $(git branch --show-current 2>/dev/null)"
cambios=$(git status --short 2>/dev/null | wc -l)
[ "$cambios" -gt 0 ] && echo "**Cambios sin commitear:** $cambios ficheros"

# PRs abiertas: la regla es una sola a la vez
if command -v gh >/dev/null; then
    prs=$(timeout 8 gh pr list --state open --json number,title,headRefName \
        --template '{{range .}}- #{{.number}} {{.title}} ({{.headRefName}}){{"\n"}}{{end}}' 2>/dev/null)
    if [ -n "$prs" ]; then
        echo "**PR abierta (una a la vez: no abras otra):**"
        echo "$prs"
    else
        echo "**PR abierta:** ninguna"
    fi
fi

if [ -z "$(docker compose ps --status running --quiet app 2>/dev/null)" ]; then
    echo "**Entorno:** parado (\`make up\`); sin él no hay tests ni Laravel Boost"
fi

# La última entrada del diario: dónde lo dejamos y el siguiente paso
echo
echo "## Última entrada de docs/DIARIO.md"
echo
awk '/^## \[/{buf=""} {buf=buf $0 "\n"} END{printf "%s", buf}' docs/DIARIO.md
