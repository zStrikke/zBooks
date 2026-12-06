# zBooks: documentación técnica

Documentación para programadores, con **el código como eje**: un mapa para leerlo. Explica por qué es así, cómo encajan las piezas y por dónde entrar. No es una guía de uso. La carpeta `docs/` se abre como bóveda de Obsidian y se lee también en GitHub.

> **El MVP en una frase:** *registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje.*
> **Pregunta filtro:** ¿esto ayuda a que un libro llegue a su siguiente lector?

## Por dónde empezar

| Para…                                        | Mira                                                                                            |
| -------------------------------------------- | ----------------------------------------------------------------------------------------------- |
| Traducir una palabra del dominio a una clase | [Glosario](glosario.md)                                                                         |
| Saber dónde va cada cosa en `app/`           | [Capas](arquitectura/capas.md)                                                                  |
| Entender un área antes de tocarla            | Su nota en [`modulos/`](#módulos)                                                               |
| Saber por qué se decidió algo                | [ADRs](adr/README.md)                                                                           |
| Levantar el proyecto y el día a día          | [Guía del desarrollador](guias/GUIA-DESARROLLADOR.md) y [`CONTRIBUTING.md`](../CONTRIBUTING.md) |
| Saber dónde lo dejamos                       | La última nota del [diario](proceso/diario/README.md)                                           |

## Módulos

Una nota por área, con la misma [plantilla](modulos/_plantilla.md): recorrido por el código, diagrama de clases, datos, asíncrono, reglas, tests, decisiones y puntos delicados.

| Módulo | Estado |
|---|---|
| [Viaje: liberar, capturar y reclamar](modulos/viaje.md) | ✅ |
| Libros: registrar, Mis libros, ficha, retirar | Pendiente |
| Geo: zonas y Libros cerca | Pendiente |
| Reseñas y moderación | Pendiente |
| Gamificación | Pendiente |
| Admin (Filament) | Pendiente |

Mientras un módulo no tiene nota, su diagrama de clases sigue en [clases por flujo](diagramas/10-clases-por-flujo.md).

## Carpetas

| Carpeta | Qué hay |
|---|---|
| [`glosario.md`](glosario.md) | Dominio en español ↔ nombres en el código |
| [`arquitectura/`](arquitectura/capas.md) | La visión de conjunto: capas (y, más adelante, contexto, datos y lo transversal) |
| [`modulos/`](modulos/_plantilla.md) | Una nota por área del código |
| [`adr/`](adr/README.md) | Decisiones de arquitectura |
| [`diagramas/`](diagramas/README.md) | UML y ER en Mermaid |
| [`diseno/`](diseno/README.md) | Maquetas por versión: `capturas/` (PNG) y `html/` (excluido en Obsidian) |
| [`analisis/`](analisis/README.md) | Análisis funcional: el qué del producto |
| [`guias/`](guias/) | Guía del desarrollador y ayuda de issues y tablero |
| [`proceso/`](proceso/diario/README.md) | La historia del proyecto: [diario](proceso/diario/README.md), [notas](proceso/notas/) y [aprendizajes](proceso/APRENDIZAJES.md) |

## Principios

- **Enlazar el código, no copiarlo:** se queda viejo en tres PRs.
- **Lo generable no se escribe a mano:** rutas, Actions, esquema y cobertura salen de `make panel`.
- **Los tests son especificación:** cada módulo dice qué tests lo protegen.
- **Se actualiza en la PR** que cambia el código (lo recuerda la plantilla de PR).

## Convenciones de la bóveda

- **Nombres de fichero** en minúsculas, sin acentos ni espacios, con guiones (las guías conservan sus nombres en mayúsculas).
- **Enlaces** relativos en Markdown, nunca `[[wikilinks]]`. A una sección, con el ancla al estilo de GitHub: `[texto](nota.md#titulo-en-minusculas)`.
- **Frontmatter** con `tipo` (`modulo`, `arquitectura`, `referencia`, `adr`, `diagrama`, `diario`, `nota`) y los campos de cada tipo, para filtrar con Bases o Dataview.
- **Imágenes y adjuntos** nuevos en `_adjuntos/`; las maquetas, en su versión de `diseno/`.
- **Diagramas** en Mermaid: Obsidian y GitHub los dibujan igual.
- **De `.obsidian/` solo se comparte `app.json`** (enlaces relativos, adjuntos en `_adjuntos/`, sin las carpetas `html/`). Plugins, apariencia y el estado de cada uno no se suben.
