---
tipo: diario
fecha: 2026-12-05
sesion: 130
iteracion: "v0.7.x (consolidación)"
---

# #130 — `docs/` como bóveda de Obsidian (#322)

**Iteración:** v0.7.x (consolidación)  ·  **Documentación**

## Hecho
- **Decisión del PO:** la documentación del proyecto se sigue en Obsidian, con `docs/` como bóveda, y se tiene que seguir leyendo bien en GitHub.
- **Ajustes compartidos** en `docs/.obsidian/app.json`: enlaces Markdown (no wikilinks) con ruta relativa, se actualizan solos al mover una nota, adjuntos en `_adjuntos/` y las carpetas `html/` de las maquetas excluidas (los PNG sí se ven). El estado de cada uno (`workspace*.json`) no se sube.
- **Portada** `docs/Inicio.md`, con el mapa de carpetas y las convenciones de la bóveda.
- **El diario, una nota por sesión** en `docs/diario/` (las 129 anteriores, partidas con un script; los títulos `###` pasan a `##`, con frontmatter `tipo`, `fecha`, `sesion` e `iteracion`). El README tiene la plantilla. El hook de inicio de Claude lee la última nota.
- **Clases por flujo, una nota por flujo** en `docs/diagramas/clases-por-flujo/`; `10-clases-por-flujo.md` queda como índice, con la notación y la tabla de las Actions.
- **Frontmatter** en ADRs (`numero`, `estado`, `fecha`) y notas (`fecha`), para filtrarlos con Bases o Dataview.
- **Movido:** las guías a `docs/guias/`, las herramientas del PDF a `scripts/analisis/` (`make analisis` ajustado) y las capturas de la v0.1.0 a `docs/diseno/v0.1.0/capturas/`.
- **Quitado:** los PDFs del análisis v1.4 y v1.5 (en el historial de git) y `diagramas/.gitkeep`. El README enlazaba aún el PDF v1.5: ahora, el v1.6.
- **Enlaces comprobados con un script:** ninguno roto en `docs/`, README, `CLAUDE.md` ni `CONTRIBUTING.md`. La única mención antigua a `docs/DIARIO.md` (sesión #003) queda como estaba, marcada con un asterisco y un enlace al diario actual cuyo *tooltip* dice que está obsoleto.

## Decisiones
- **Enlaces compatibles con GitHub** en lugar de `[[wikilinks]]`. A una sección, con el ancla al estilo de GitHub.
- **Sin índice manual del diario:** GitHub y Obsidian ordenan las notas por nombre (fecha y número), y mantener una tabla sería otra tarea en cada sesión.

## Siguiente paso
Abrir `docs/` en Obsidian y probarlo; después, #295, #316, #309 y #308.

---

← [#129 — Libros cerca: punto del mapa ↔ fila (#295)](2026-12-05-129-libros-cerca-punto-del-mapa-fila-295.md) · [#131 — `make analisis` en un contenedor temporal (#325)](2026-12-05-131-make-analisis-en-un-contenedor-temporal-325.md) →
