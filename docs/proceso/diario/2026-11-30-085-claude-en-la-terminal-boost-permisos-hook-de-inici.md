---
tipo: diario
fecha: 2026-11-30
sesion: 85
iteracion: "5 (v0.6.0)"
---

# #085 — Claude en la terminal: Boost, permisos, hook de inicio y navegador en local (#202)

**Iteración:** 5 (v0.6.0)

## Hecho
- **Con el PO:** la terminal es la mejor herramienta para programar, porque Claude usa el Docker del PO y el «primero el test» se cumple de verdad. La app de escritorio queda para pensar (refinamiento, maquetas, revisiones). Escrito en la guía del desarrollador (sección 5), con «una sesión por copia del repo» y el modelo según la tarea.
- **Laravel Boost** (`require --dev`) con el servidor MCP en Docker (`.mcp.json`); el plugin de Claude Code, que busca `php` en el PC, queda desactivado en el proyecto. No se ha ejecutado `boost:install`, porque reescribiría `CLAUDE.md` con sus guías.
- **`.claude/settings.json`** compartido: `make test`, `lint`, `analyse`, `check`, `navegador` y las herramientas de lectura de Boost sin preguntar; el hook de inicio y la barra de estado.
- **Hook de inicio** (`scripts/claude-session-start.sh`): rama, cambios, PR abierta, entorno y la última entrada del diario en el contexto de Claude al empezar.
- **Barra de estado** (`scripts/claude-statusline.sh`): modelo · rama · PR abierta · entorno.
- **`/code-review medium` antes de abrir cada PR**, en `CLAUDE.md`.
- **Tests de navegador en local (`make navegador`):** Node y las dependencias de Chromium en la imagen, Chromium en el volumen `playwright`. Los tests fuerzan los assets compilados (`Vite::useHotFile`): con `make front` en marcha, `public/hot` apuntaba a `localhost:5173` y los mapas no cargaban.
- Pasada la suite mínima de la PR 2 de la #195 (#201) en local: todo en verde. El hook de pre-push no era el del repo (`core.hooksPath` vacío; uno viejo lanzaba `make check`): activado con `make hooks`.

- **Tras `/code-review medium`** (la regla nueva, estrenada aquí): fuera los permisos con comodín (`make test *` dejaba colar comandos en el host a través de `c="…"`); la barra repetía el número de la PR y decía «sin PR abierta» si GitHub no respondía; la versión de Playwright de la imagen sale de `package-lock.json`; scripts con nombres en inglés y `.claude/settings.local.json` en `.gitignore`. Descartado: el plugin de Boost sí queda desactivado (`claude mcp list`).

## Aprendido
- **`make test` sin filtros fallaba en local** desde la #167: Pest Browser arranca Playwright con `node` en cada ejecución, aunque el grupo `navegador` esté excluido, y el contenedor no tenía Node. Con ficheros concretos no se notaba.
- Boost 2 trae menos herramientas que la 1 (sin `list-routes` ni `tinker`). Los nombres de los permisos se sacaron del propio servidor (`tools/list`), no de memoria.
- Abrí el commit de esta rama con la #201 todavía abierta, porque el comando no se paró al ver la PR. El hook de inicio la enseña ahora desde el principio.

## Siguiente paso
El PO revisa y fusiona → reinicia Claude Code (Boost, hook y barra) y `make build` si no lo hace `post-pull` → PR 3 de la #195.

---

← [#084 — ZBID en la ruta y lecturas en Actions (#195, PR 2)](2026-11-30-084-zbid-en-la-ruta-y-lecturas-en-actions-195-pr-2.md) · [#086 — El enlace de reclamación, dentro de la captura (#195, PR 3)](2026-11-30-086-el-enlace-de-reclamacion-dentro-de-la-captura-195.md) →
