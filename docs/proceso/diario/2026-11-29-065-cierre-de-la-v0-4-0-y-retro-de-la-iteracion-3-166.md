---
tipo: diario
fecha: 2026-11-29
sesion: 65
iteracion: "3 (v0.4.0)"
---

# #065 — Cierre de la v0.4.0 y retro de la iteración 3 (#166)

**Iteración:** 3 (v0.4.0)  ·  **Cierre**

## Hecho
- Prueba manual del PO con el guion de la #152: todo bien salvo el mapa de la ciudad vacío (#164, arreglado).
- CHANGELOG `[0.4.0] - 2026-11-29`, versión `0.4.0`, README y lecciones nuevas en Aprendizajes.
- Issue #167 (prueba de los mapas en el navegador) y #163 (código en inglés y Form Requests) en la v0.5.0.

## Retro de la iteración 3
Con las preguntas de [Aprendizajes](../APRENDIZAJES.md#preguntas-para-una-retro). Propuesta de Claude; el PO está de acuerdo y añade lo suyo.

1. **¿Funcionaron las acciones de la retro anterior?** En parte.
   - «Dónde mirar con calma» va en todas las PRs.
   - No subir a una PR fusionada falló dos veces más (#146, #152). Ahora es una comprobación antes de cada push, en `CLAUDE.md`.
   - Las preguntas del refinamiento funcionaron; salió la 10 («¿qué pasa en el mundo real sin que la web se entere?»).
2. **¿Qué decisiones cambiamos después de construirlas?**
   - El estado del libro, que mezclaba tiempo y sitio, pasó a «quién lo tiene».
   - Reclamar la captura solo mientras el invitado tiene el libro.
   - Fuera «dónde lo encontraste» al dejarlo en otro sitio (#147).
   - Las tres las vio el PO al revisar. Se habrían visto antes recorriendo las maquetas con un caso real.
3. **¿Qué fallos llegaron al PO?** Texto de Blade colado en la captura y el mapa de la ciudad vacío (#164). Ningún test los cazaba: uno de vista, otro de JavaScript.
4. **¿El ritmo es sostenible?** Muchas PRs en un día, y dos veces dos abiertas a la vez. Pero las revisiones encontraron cosas de fondo.
   - **PO:** quiere hablar más por las PRs y dar más autonomía en las iteraciones, sin revisar PRs eternas ni que Claude trabaje en cosas que luego cambien.
5. **¿Estamos más cerca de la frase?** Sí: el ciclo entero funciona. Faltan el mapa del viaje y «Libros cerca» (v0.5.0).
6. **¿Sobra o falta alguna herramienta?** Falta probar el JavaScript. Sobraba la suite entera en local antes de cada push (resuelto en #161).

## Decisiones (acciones para la v0.5.0)
- **Autonomía después del refinamiento:** las maquetas se recorren con un caso real (quién, qué tiene, qué hace después) y, aprobadas, Claude avanza historia a historia sin esperar instrucciones. Si una historia obliga a cambiar una decisión, para y pregunta. Así no se trabaja en cosas que luego cambian.
- **PRs pequeñas y la conversación en la PR:** una historia por PR y una sola abierta, también cuando el PO pide dos cosas seguidas. El PO comenta en las líneas y Claude responde en el hilo. Si una PR crece, se parte.
- **Prueba de los mapas en el navegador** (#167).

## Siguiente paso
Etiqueta `v0.4.0` y release (PO) → cerrar la épica #21 y el hito, `0.5.0-dev` → refinamiento de la v0.5.0 en un chat nuevo.

---

← [#064 — Prueba manual: el mapa de la ciudad salía vacío (#164)](2026-11-29-064-prueba-manual-el-mapa-de-la-ciudad-salia-vacio-164.md) · [#066 — Refinamiento de la v0.5.0 (#169)](2026-11-29-066-refinamiento-de-la-v0-5-0-169.md) →
