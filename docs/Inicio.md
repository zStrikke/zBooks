# zBooks: documentación

Portada de la documentación del proyecto. La carpeta `docs/` se abre como bóveda de Obsidian y se lee también en GitHub: los enlaces son Markdown con ruta relativa, nunca `[[wikilinks]]`.

> **El MVP en una frase:** *registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje.*
> **Pregunta filtro:** ¿esto ayuda a que un libro llegue a su siguiente lector?

## Por dónde empezar

| Para… | Mira |
|---|---|
| Saber dónde lo dejamos | La última nota de [`diario/`](diario/README.md) |
| Saber qué es zBooks y qué entra | [Análisis funcional](analisis/analisis-funcional.md) y [alcance del MVP](notas/2026-11-28-alcance-mvp.md) |
| Trabajar en el código | [Guía del desarrollador](guias/GUIA-DESARROLLADOR.md) y [`CONTRIBUTING.md`](../CONTRIBUTING.md) |
| Entender issues, tablero y etiquetas | [Ayuda: issues y tablero](guias/AYUDA-ISSUES-Y-TABLERO.md) |
| Preparar una retro o un refinamiento | [Aprendizajes](guias/APRENDIZAJES.md) |

## Carpetas

| Carpeta | Qué hay | Una nota por… |
|---|---|---|
| [`diario/`](diario/README.md) | Diario de desarrollo | Sesión de trabajo |
| [`notas/`](notas/) | Refinamientos, cierres, revisiones y ejercicios | Conversación o tema |
| [`adr/`](adr/README.md) | Decisiones de arquitectura | Decisión |
| [`diagramas/`](diagramas/README.md) | UML y ER en Mermaid, y las [clases por flujo](diagramas/10-clases-por-flujo.md) | Diagrama o flujo |
| [`diseno/`](diseno/README.md) | Maquetas por versión: `capturas/` (PNG) y `html/` (excluido en Obsidian) | Versión |
| [`analisis/`](analisis/README.md) | Análisis funcional (fuente, PDF vigente y cambios pendientes) | — |
| [`guias/`](guias/) | Guías de consulta del día a día | Guía |

## Convenciones de la bóveda

- **Nombres de fichero** en minúsculas, sin acentos ni espacios, con guiones (las guías conservan sus nombres en mayúsculas).
- **Enlaces** relativos en Markdown. A una sección, con el ancla al estilo de GitHub: `[texto](nota.md#titulo-en-minusculas)`.
- **Frontmatter** en diario (`tipo: diario`, `fecha`, `sesion`, `iteracion`), notas (`tipo: nota`, `fecha`), ADRs (`tipo: adr`, `numero`, `estado`, `fecha`) y diagramas de flujo (`tipo: diagrama`): sirve para filtrarlos con Bases o Dataview.
- **Imágenes y adjuntos** nuevos en `_adjuntos/`; las maquetas, en su versión de `diseno/`.
- **Diagramas** en Mermaid: Obsidian y GitHub los dibujan igual.
- Los ajustes compartidos están en `.obsidian/app.json`; el estado de cada uno (`workspace.json`) no se sube.
