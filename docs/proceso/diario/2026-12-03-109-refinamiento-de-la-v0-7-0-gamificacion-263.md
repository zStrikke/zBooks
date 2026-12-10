---
tipo: diario
fecha: 2026-12-03
sesion: 109
iteracion: "6 (v0.7.0)"
---

# #109 — Refinamiento de la v0.7.0: gamificación (#263)

**Iteración:** 6 (v0.7.0)  ·  **Refinamiento**

## Hecho
- **Cierre de la v0.6.0 terminado:** #261 fusionada, release `v0.6.0` publicada, y la épica #23 y el hito, cerrados.
- **Refinamiento** con las once preguntas, una a una con el PO: [nota](../notas/2026-12-03-refinamiento-v0.7.0.md). Principio: la gamificación enseña **lo que han provocado tus libros** en otras personas; los puntos y el nivel acompañan.
- **Historias:** #259 → #265 (3 libros al día) → #266 (eventos de dominio) → #267 (puntos) → #268 (niveles) → #269 (insignias y aviso) → #270 (repercusiones) → #82 (perfil apaisado) → #271 (likes) → #272 (demo). Épica #24 reescrita.
- **Perfil:** el PO elige la opción C del lienzo con cambios (bio, «zBooks» en el reverso, giro con botón, «Lo que han provocado tus libros», nivel y vitrina de insignias).
- **Maquetas (#264)** aprobadas y exportadas a `docs/diseno/v0.7.0`: perfil (anverso y reverso), ficha con repercusión, aviso de nivel y likes, y registrar con el tope. Van en esta misma PR a petición del PO: es la preparación de la iteración.
- **ADR-0023** (eventos de dominio y listeners en cola), **ADR-0004** y **ADR-0010** revisados, diagrama 05 al día y `cambios-pendientes.md` al día con la v0.6.0 y la v0.7.0. Versión `0.7.0-dev`.
- **Fuera:** rankings, configuración en el panel y detección de trampas → #273 (ideas para una iteración del panel). Del QR a capturar (#254) → futura iteración de mejoras. Comentarios en #218, #37 y #25.
- **#262:** la comprobación de `master` en `CLAUDE.md` pasa a `rules/branches/master` (el porqué, en la #108). Hoy devuelve `deletion`, `non_fast_forward`, `pull_request` y `required_status_checks`.
- **`CLAUDE.md` adelgazado** a petición del PO: fuera lo repetido en `CONTRIBUTING.md` §1 y §5, lo que ya exigen el ruleset y el hook de pre-push, y dos reglas que decían lo mismo sobre PRs fusionadas.

## Decisiones
- Sin límites diarios de puntos; en su lugar, nadie registra más de 3 libros al día.
- Liberar y capturar puntúan una vez por ejemplar y persona; una reseña borrada u ocultada resta.
- Un invitado no da puntos ni cuenta como lector hasta que reclama su captura.
- Las insignias y el nivel, una vez conseguidos, no se pierden.
- Aviso de insignia al recargar; Reverb, con los canales de la v0.8.0.
- Likes hechos a mano, sin paquete y sin puntos.

## Siguiente paso
#259 (avisos en crudo), la primera historia.

---

← [#108 — Cierre de la v0.6.0 y retro de la iteración 5 (#258)](2026-12-03-108-cierre-de-la-v0-6-0-y-retro-de-la-iteracion-5-258.md) · [#110 — Avisos en crudo en el layout (#259)](2026-12-03-110-avisos-en-crudo-en-el-layout-259.md) →
