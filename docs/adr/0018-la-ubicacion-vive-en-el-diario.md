---
tipo: adr
numero: 18
estado: aceptado
fecha: 2026-11-28
---

# ADR-0018: La ubicación vive en el diario, no en el libro ni en una tabla de liberaciones

- **Estado:** Aceptado
- **Fecha:** 2026-11-28
- **Decisores:** PO, Claude

## Contexto

El diagrama 06 tenía una tabla `releases` (liberaciones), pensada para la liberación libre, la controlada (a un destinatario) y la hecha en una zona ZBZ, con su punto, el texto del sitio y una pista. El diario (`journal_entries`) guardaría además la ciudad de las capturas.

En el refinamiento de la v0.4.0 (diario #051) el PO vio que mezclábamos estados en el tiempo con estados geográficos. Decidimos que **el estado dice quién tiene el libro y el diario guarda qué pasó y dónde**. Además, la liberación controlada y en ZBZ quedaron fuera del MVP.

## Opciones consideradas

1. **Tabla `releases`** para liberar y la ubicación de las capturas en el diario: dos sitios para lo mismo («dónde estuvo el libro»), y una tabla cuyos tipos extra no existen en el MVP.
2. **La ubicación en el libro** (`books.location`): solo guarda la última y se pierde el viaje.
3. **La ubicación en cada entrada del diario:** `place_name`, `location` (punto) y `location_kind` (punto exacto o ciudad).

## Decisión

Elegimos la **opción 3**. Cada entrada del diario puede llevar un sitio:

- **Liberar:** punto exacto, obligatorio, con el nombre del sitio; la pista va en `body`.
- **Capturar (#130):** opcional, el punto o solo la ciudad.

«Dónde está» en la ficha es la última entrada con sitio, y siempre se dice que es la *última ubicación registrada*: el libro se mueve sin avisar. Si el libro está en la estantería de un usuario no se enseña, porque llevaría hasta él.

Unas restricciones `CHECK` aseguran que el sitio va entero (punto, tipo y nombre juntos) y que liberar siempre lleva un punto exacto.

## Consecuencias

**Positivas**
- Un solo sitio para el viaje: el mapa de la v0.5.0 une las entradas con sitio, por orden, y se salta las que no lo tienen.
- Menos tablas en el MVP.

**Negativas**
- Si vuelve la liberación controlada o en ZBZ, sus datos (destinatario, zona) irán en columnas nuevas del diario o en una tabla aparte. Se decidirá entonces.

## Referencias

- #129 · #130 · diagramas 03 y 06 · [Refinamiento de la v0.4.0](../proceso/notas/2026-11-28-refinamiento-v0.4.0.md)

## Revisión 2026-11-29

**Refinamiento de la v0.5.0 (#169, #175).** Al diseñar el viaje, el PO decidió que una captura sin decir dónde **también es una parada**: sale en la lista y el mapa la dibuja como una curva que se difumina, con una interrogación, entre las paradas vecinas. Ya no «se salta».

- Sigue sin tener coordenadas: no suma kilómetros. Los km se calculan entre las paradas con sitio, saltándola (`ST_Length` sobre las paradas con `location`).
- Las paradas de solo la ciudad (`location_kind = city`) entran en la línea con el punto de la ciudad y sus km se muestran como aproximados (≈).
- El viaje es público, como el diario (CU-04), y va en una pestaña «Viaje» de la ficha. Con el libro en una estantería llega hasta la última parada conocida, sin dibujar el tramo hacia quien lo tiene.
- El modelo de datos no cambia.
