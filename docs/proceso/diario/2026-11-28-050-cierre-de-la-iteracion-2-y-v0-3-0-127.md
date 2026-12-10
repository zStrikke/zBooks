---
tipo: diario
fecha: 2026-11-28
sesion: 50
iteracion: "2 (v0.3.0)"
---

# #050 — Cierre de la iteración 2 y v0.3.0 (#127)

**Iteración:** 2 (v0.3.0)  ·  **Un día de trabajo** (28 de noviembre)

## Hecho
- **v0.3.0:**
  - ZBID con formato propio (ADR-0015);
  - registrar libros, con datos por ISBN desde zBooks u Open Library, donde el ISBN manda (ADR-0017);
  - Mis libros;
  - ficha pública que no dice quién tiene el libro;
  - etiqueta para imprimir con QR (ADR-0016);
  - corregir datos;
  - panel del proyecto (`make panel`).
- 332 tests; 82 casos marcados como críticos (seguridad, privacidad y datos).
- CHANGELOG `[0.3.0]`, versión `0.3.0`, README y `cambios-pendientes.md` al día.
- **[Aprendizajes](../APRENDIZAJES.md)** (#125): preguntas para la retro y lecciones. Ahora también **preguntas para empezar un refinamiento**.

## Retro de la iteración 2
Con las preguntas de [Aprendizajes](../APRENDIZAJES.md#preguntas-para-una-retro). PO y Claude.

1. **¿Funcionaron las acciones de la retro anterior?** Sí.
   - **PO:** se centró en no añadir lo que complica; lo que quedaba cojo sí entró. El panel fue un capricho para probar.
   - **Claude:** la frase del MVP filtró de verdad, y las ideas fueron a issues (#104, #121, #124). La regla de «una PR a la vez» se rompió una vez (#114 y #116, con conflictos).
2. **¿Qué decisiones cambiamos después de construirlas?**
   - **PO:** la búsqueda por ISBN. Era básica y se dejó para el final, por mirar a los usuarios más que a los libros.
   - **Claude:** el modelo de datos al corregir (obra separada → «el ISBN manda»). Lo de obra y ejemplar estaba diseñado, pero nadie preguntó qué pasaba al corregir. Y la #111 seguía diciendo «corregir antes de guardar» cuando el ADR-0017 decía lo contrario.
3. **¿Qué fallos llegaron al PO?**
   - **PO:** nada grave. Solo que se podían editar los datos tras buscar por ISBN, normal en algo improvisado.
   - **Claude:** `make panel` petaba. Lo di por bueno con una prueba hecha antes de mi último cambio, y los tests no lo generaban con todos los informes.
4. **¿El ritmo es sostenible?**
   - **PO:** no. A veces confía mucho en lo que hace Claude sin revisarlo a fondo.
   - **Claude:** unas diez PRs en un día. Además, tres veces subí un commit a una PR ya fusionada (#116 → #117, #120 → #122).
5. **¿Estamos más cerca de la frase?**
   - **PO:** sí. Falta capturar y cerrar el ciclo registrar → liberar → capturar → ver el diario.
6. **¿Sobra o falta alguna herramienta?**
   - **PO:** no.

## Decisiones (acciones para la v0.4.0)
- **Revisar con calma lo que importa:** cada PR lleva una sección **«Dónde mirar con calma»** con las 1-3 cosas de más riesgo (privacidad, datos, decisiones). Así la confianza tiene dónde apoyarse, sin revisar todo con el mismo detalle. Si el ritmo no deja revisar, se baja.
- **Claude no sube nada a una PR ya «lista para revisar»:** comprueba antes que sigue abierta; si no, abre otra desde master.
- **Preguntas al empezar cada refinamiento** ([Aprendizajes](../APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento)), entre ellas qué es de la obra y qué del ejemplar, y qué es básico y lo estamos dando por hecho.

## Pendiente
- **Análisis funcional v1.6:** se aplazó al refinamiento de la v0.3.0 y sigue sin hacerse. `cambios-pendientes.md` está al día; se publica en el refinamiento de la v0.4.0.

## Siguiente paso
Etiqueta `v0.3.0` y release (PO) → cerrar el hito y `0.4.0-dev` → refinamiento de la v0.4.0 (liberar y capturar), empezando por sus preguntas.

---

← [#049 — Autocompletar por ISBN con Open Library (#111)](2026-11-28-049-autocompletar-por-isbn-con-open-library-111.md) · [#051 — Refinamiento de la v0.4.0: liberar y capturar (#135)](2026-11-28-051-refinamiento-de-la-v0-4-0-liberar-y-capturar-135.md) →
