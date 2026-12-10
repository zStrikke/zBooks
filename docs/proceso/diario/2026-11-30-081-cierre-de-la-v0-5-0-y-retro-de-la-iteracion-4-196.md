---
tipo: diario
fecha: 2026-11-30
sesion: 81
iteracion: "4 (v0.5.0)"
---

# #081 — Cierre de la v0.5.0 y retro de la iteración 4 (#196)

**Iteración:** 4 (v0.5.0)  ·  **Cierre**

## Hecho
- **El MVP funciona entero:** registrar, obtener el ZBID, liberar, capturar y ver el viaje en un mapa con sus km, más «Libros cerca» y una demo de Barcelona para probarlo.
- CHANGELOG `[0.5.0] - 2026-11-30`, versión `0.5.0`, README, lecciones nuevas en Aprendizajes (y la pregunta 11 del refinamiento) y una regla nueva en `CLAUDE.md` (JavaScript y mapas).
- La #195 (lecturas y flujos en Actions) queda revisada y como primera tarea de la v0.6.0. La #173 pasó a Post-MVP.

## Retro de la iteración 4
Propuesta de Claude; el PO está de acuerdo.

1. **¿Funcionaron las acciones de la retro anterior?** Sí, las tres.
   - **Autonomía tras el refinamiento:** doce PRs historia a historia, parando en cada una. Solo hubo que parar para una decisión (#173).
   - **La conversación en las PRs:** comentarios del PO respondidos en su hilo.
   - **Prueba de los mapas en el navegador (#167):** cazó a la primera un fallo real que ya estaba en `master`.
2. **¿Qué decisiones cambiamos después?**
   - La #173 salió del MVP porque no había datos de los que sacarla. Se habría visto preguntando «¿de dónde sale este dato hoy?» (pregunta 11 nueva).
   - La demo se amplió porque se quedaba corta para probar a mano (#191).
3. **¿Qué fallos llegaron al PO?**
   - La ruta `zbid.search` (91 tests rojos en la CI), el ancla de avisos y los mapas rotos, los tres por el script de renombrado de la #163. `vite build` y `node --check` no ejecutan el código.
   - La falta de `ext-sockets` en Docker (#189): la CI y el entorno de Claude la traían sin pedirla.
4. **¿El ritmo es sostenible?** Muchas PRs en un día otra vez, pero pequeñas, con tests en local desde que Claude tiene PHP 8.4 y con «Dónde mirar con calma» en todas.
5. **¿Estamos más cerca de la frase?** La frase ya funciona. Para que alguien lo use de verdad faltan producción (v1.0.0) y algo de administración.
6. **¿Qué sobraba o faltaba?**
   - Faltaban un entorno con PHP 8.4 para Claude (resuelto) y una vía para propuestas espontáneas (plantilla «Propuesta», #193).
   - Falta afinar la CI (#179, Post-MVP).

## Decisiones (acciones para la v0.6.0)
- **Renombrados con prueba:** un cambio automático en JS o en vistas se comprueba ejecutándolo (tests de navegador o en pantalla). Ya está en `CLAUDE.md`.
- **Pregunta 11 en el refinamiento:** «¿de dónde sale hoy cada dato que va a enseñar una pantalla?».
- **La #195 primero,** antes de cualquier funcionalidad nueva de la v0.6.0.

## Siguiente paso
Etiqueta `v0.5.0` y release (PO) → cerrar la épica #22 y el hito, `0.6.0-dev` → refinamiento de la v0.6.0 en un chat nuevo, empezando por la #195.

---

← [#080 — Plantilla «Propuesta» (#193)](2026-11-30-080-plantilla-propuesta-193.md) · [#082 — Capas: ADR-0020, test de arquitectura y closures (#195, 1 de 4)](2026-11-30-082-capas-adr-0020-test-de-arquitectura-y-closures-195.md) →
