---
tipo: diario
fecha: 2026-11-30
sesion: 87
iteracion: "5 (v0.6.0)"
---

# #087 — `$(c)` sin comillas en el Makefile y cierre de la #195 (#206)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#206:** `c="…"` se parte en argumentos con `xargs`, que entiende las comillas como la terminal pero no interpreta `|`, `;` ni `*`. Make guarda `c`, `s`, `destino`, `desde` y `ver` tal cual (`override c := $(value c)`), porque si no expande un `$(shell …)` del valor y lo ejecuta en el PC (comprobado). Una comilla sin cerrar para con error y el eco enseña los argumentos tal como llegan.
- **Probado a mano:** comillas con espacios, `--filter=A|B`, el apaño antiguo `c="'…'"`, inyecciones con `;`, `$( )`, backticks y `$(shell …)` en `c` y en `s`, comodines, `--version`, `c` vacío y el código de salida. Y **todos los destinos del Makefile** (`help`, `hooks`, `build`, `up`, `assets`, `queue-restart`, `lint`, `format`, `analyse`, `insights`, `migrate`, `post-pull ver=1`, `descargar-docs`, `demo`, `check`, `navegador`, `panel`, `psql`, `shell`, `front`, `restart` y `setup`) en verde, salvo `fresh`, que no se lanzó porque borra los datos de desarrollo, y `analisis`, que necesita Node y pandoc en el PC (no tiene que ver con esto).
- **#195 cerrada sin la PR 4** (decisión del PO): los demás controladores ya siguen la directriz. La #204 (PR 3) fusionada con la CI en verde.
- **Issues de la revisión de la #204:** #205 (el límite de capturas de invitados gasta el intento aunque la captura falle; Post-MVP) y esta #206.

## Problemas / bloqueos
- Volver a permitir `Bash(make test *)` en `.claude/settings.json` lo bloqueó el control de permisos de Claude Code: Claude no amplía sus propios permisos. Si el PO lo quiere, lo añade él; con este arreglo `c` ya no puede ejecutar nada en el PC.

## Aprendido
- El primer arreglo (`set -f` y `$$c` sin comillas) rompía las comillas dentro de `c`; lo vio `/code-review`.
- El `printf` de uutils responde a `--version` aunque no sea su primer argumento: `xargs printf` se tragaba `c="--version"`. Se usa el `printf` integrado de `sh`.

## Siguiente paso
El PO fusiona → **arranque de la v0.6.0 en un chat nuevo**: `0.6.0-dev` en `config/app.php` y refinamiento de la épica #23 (Filament: recursos, roles y denuncias; reseñas y valoración media por obra), con la pregunta 11 y maquetas antes de programar.

---

← [#086 — El enlace de reclamación, dentro de la captura (#195, PR 3)](2026-11-30-086-el-enlace-de-reclamacion-dentro-de-la-captura-195.md) · [#088 — Preparar el refinamiento de la v0.6.0 (#208)](2026-11-30-088-preparar-el-refinamiento-de-la-v0-6-0-208.md) →
