---
tipo: diario
fecha: 2026-11-30
sesion: 89
iteracion: "5 (v0.6.0)"
---

# #089 — Xdebug en el entorno de desarrollo (#210)

**Iteración:** 5 (v0.6.0)

## Hecho
- **Xdebug 3.5 en la imagen, apagado:** `docker/php/xdebug.ini` con `xdebug.mode = off`, `start_with_request = trigger` y el puerto 9003 en `host.docker.internal` (en Linux, `extra_hosts: host-gateway` en `app`). La variable `XDEBUG_MODE` del servicio `app` (por defecto `off`) manda sobre el ini, así que se enciende sin reconstruir la imagen.
- **`make xdebug`** recrea `app` con `XDEBUG_MODE=debug` hasta el próximo `make up`; **`make xdebug-test c="…"`** lanza Pest con Xdebug y el disparador, sin tocar el contenedor. La cola queda fuera: el disparador de una página no llega al job, y la guía explica cómo lanzar un worker a mano.
- **Guía:** sección «Depurar con Xdebug (VS Code)» con el `launch.json` (`.vscode` no va al repo), las páginas, los tests, los jobs y qué mirar si VS Code no se para (cortafuegos incluido).
- **Revisión del PO:** en vez del parámetro en cada enlace, la extensión *Xdebug Helper* o `?XDEBUG_SESSION_START=1` una vez (deja la cookie; `?XDEBUG_TRIGGER=1` no). La guía avisa de que `make up` lo apaga: le pasó al PO al probarlo. El aviso de «encendido» estuvo en la barra de estado de Claude Code, pero el PO lo prefiere en su prompt de bash (fuera del repo); `make status` (#212) también lo dirá.
- **Probado** con un listener DBGp en el puerto 9003 en lugar de VS Code: una página con `?XDEBUG_TRIGGER=1` conecta y sin él no; `make xdebug-test` conecta desde Pest; el worker a mano conecta; `make up` lo deja en `off` y el grupo `critico` tarda lo mismo (6 s).

## Aprendido
- Con `start_with_request = trigger`, un proceso de CLI largo (el worker) solo mira `XDEBUG_TRIGGER` al arrancar: el disparador de la petición que encola un job no viaja con él.

## Siguiente paso
El PO lo prueba con VS Code y fusiona → **chat nuevo**: refinamiento de la épica #23 (Filament: recursos, roles y denuncias; reseñas y valoración media por obra), con las once preguntas y maquetas antes de programar.

---

← [#088 — Preparar el refinamiento de la v0.6.0 (#208)](2026-11-30-088-preparar-el-refinamiento-de-la-v0-6-0-208.md) · [#090 — `make status` (#212)](2026-11-30-090-make-status-212.md) →
