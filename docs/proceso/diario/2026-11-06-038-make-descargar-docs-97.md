---
tipo: diario
fecha: 2026-11-06
sesion: 38
iteracion: "1 (v0.2.0)"
---

# #038 — `make descargar-docs` (#97)

**Iteración:** 1 (v0.2.0)

## Hecho
- **`make descargar-docs`:** trae `master` de GitHub y empaqueta `docs/` en `zbooks-docs-AAAA-MM-DD.zip` (o en `destino=`), dentro de una carpeta `zbooks-docs/`. Al terminar dice de qué commit sale y cuántos ficheros lleva. El zip está en `.gitignore`.

## Decisiones
- **`git archive` sobre `origin/master` recién traído** en vez de bajar el zip de GitHub: es lo mismo que hay en GitHub, no depende de que el repo sea público ni de un token, y no toca tu rama ni tus cambios sin guardar.

---

← [#037 — Menú de usuario en la cabecera (#95)](2026-11-06-037-menu-de-usuario-en-la-cabecera-95.md) · [#039 — Interruptor de Mi zona (#99)](2026-11-06-039-interruptor-de-mi-zona-99.md) →
