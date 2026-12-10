---
tipo: diario
fecha: 2026-11-30
sesion: 91
iteracion: "5 (v0.6.0)"
---

# #091 — `make front` cambiaba `package-lock.json` (#214)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#213 fusionada** (`make status`, `make xdebug-off` y validar en local antes de subir).
- **#214:** `package.json` no tenía `name` y el `npm install` de `make front` usaba el de la carpeta del contenedor (`/var/www/html`): `package-lock.json` pasaba de `"name": "zbooks"` a `"html"` en cada arranque. Con `"name": "zbooks"` en `package.json`, el lock lo apunta una vez en su raíz (va en este commit) y ya no cambia.
- **Probado:** `make front` dos veces seguidas (la segunda no toca el lock) y `make assets` (`npm ci`) tampoco.
- **Sin `/code-review`, por decisión del PO:** dos líneas sin lógica. La CI completa sí, porque toca `package-lock.json` (de ahí sale la versión de Playwright de la imagen).
- **#215 (Post-MVP):** CI corta para cambios menores y hotfixes, idea del PO. Los ficheros de texto (`.md`, `.txt`…) se saltarían los tests siempre, y una rama de hotfix que solo pueden subir los mantenedores, también, con la CI completa al fusionar.

## Siguiente paso
El PO fusiona → **chat nuevo**: refinamiento de la épica #23 (Filament: recursos, roles y denuncias; reseñas y valoración media por obra), con las once preguntas y maquetas antes de programar.

---

← [#090 — `make status` (#212)](2026-11-30-090-make-status-212.md) · [#092 — Refinamiento de la v0.6.0 (#219)](2026-11-30-092-refinamiento-de-la-v0-6-0-219.md) →
