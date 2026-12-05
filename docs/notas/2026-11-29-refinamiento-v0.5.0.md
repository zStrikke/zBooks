---
tipo: nota
fecha: 2026-11-29
---

# Refinamiento de la v0.5.0: el viaje y libros cerca

Refinamiento del 2026-11-29 (#169), con las [preguntas para empezar un refinamiento](../guias/APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento). Épica #22. Alcance general: [Alcance del MVP](2026-11-28-alcance-mvp.md).

## Las preguntas

**1. Tramo de la frase y demo.** *…y yo veo su viaje.*
> Demo: registro un libro y lo libero; dos personas lo capturan y lo dejan en otras ciudades; en su ficha veo el mapa con la línea y los km; y «Libros cerca» me enseña los liberados junto a mi zona.

**2. ¿Qué es básico y lo damos por hecho?**
- Que el viaje salga de lo que ya existe: la ubicación vive en el diario (ADR-0018). No se guarda nada nuevo.
- Que el recorrido aguante lo incompleto: capturas sin lugar, solo ciudad, un único punto.
- Que quien ve el viaje no pueda saber quién tiene el libro (ADR-0010).

**3. Qué entra y qué no.**

| Dentro | Fuera |
|---|---|
| Recorrido y km (#170) y mapa en la ficha (#171) | Reproducir el viaje y línea temporal |
| «Libros cerca» (#172) y lista «sin especificar» (#173) | Agrupar marcadores, filtros, buscar en otro sitio, avisos |
| Datos de demo en Barcelona (#34) | Búsqueda de texto completo, zonas ZBZ, campana |
| Prueba de los mapas en el navegador (#167) | Endpoints GeoJSON (v0.11.0) |
| Refactor de inglés y Form Requests (#163), al principio | |

El aviso por email ya salió en la v0.4.0 (#133).

**4. De quién es cada dato.** No hay datos nuevos: el viaje es una lectura de `journal_entries`, y «Libros cerca» lee la última ubicación de cada libro liberado y la zona del miembro. Nada que crear, cambiar ni borrar.

**5. Público y privado.**
- El viaje es **público**, como el diario (CU-04): sitios y fechas en franja; nunca quién ni la hora (ADR-0010). Lo privado para quien registró serán las estadísticas y la tarjeta compartible, después del MVP.
- Con el libro en una estantería, el viaje llega hasta el último sitio donde se dejó; no se dibuja el tramo hacia quien lo tiene (ADR-0018).
- «Libros cerca» pide sesión y Mi zona encendida. La distancia es aproximada.

**6. Decisiones del PO.**
1. **Viaje hasta el último sitio donde se dejó** cuando alguien tiene el libro.
2. **Sin Mi zona, «Libros cerca» invita a activarla.** «Buscar en otro sitio» queda post-MVP.
3. **Solo ciudad:** el punto de la ciudad no es un sitio exacto.
   - En «Libros cerca» van en una **lista aparte**, «sin especificar por tu zona»: sin marcador ni distancia, solo ciudad y fecha en franja.
   - Cuentan como «tu zona» si el punto de la ciudad cae dentro del radio más un margen fijo (no guardamos el área de la ciudad). Se descartó comparar por nombre: «Barcelona» y «Barcelona, España» no coinciden.
   - En el viaje, las paradas de solo ciudad van con círculo, dentro de la línea y con km aproximados (≈).
4. **El refactor #163 va al principio**, partido por áreas en PRs pequeñas, antes de las historias nuevas.
5. **Al validar las maquetas (2026-11-29):**
   - El viaje va en una **pestaña «Viaje»** de la ficha, con el mapa grande cargado solo al abrirla. La ficha conserva el mapa pequeño de «Dónde está*» y enlaza al viaje con un resumen. Se descartó la imagen fija: obliga a generarla en el servidor con teselas y encaja mejor en la tarjeta compartible (RF-18).
   - Paradas y diario en **orden cronológico**.
   - Una captura sin decir dónde es una **parada sin sitio**: sale en la lista y, en el mapa, como una curva que se difumina con una «?». No suma km: se miden entre las paradas con sitio. ADR-0018 revisado.
   - El sitio donde se encontró un libro que alguien se queda cuenta como parada (Girona en el caso real), aunque no se sepa dónde lo tiene ahora.

**7. ADRs e issues afectados.**
- ADR-0018 y ADR-0010: se aplican; no cambian.
- ADR-0006, ADR-0013 y ADR-0014: PostGIS (`geography`), Mi zona y Leaflet con las teselas.
- Épica #22 reescrita sin el email; README con la hoja de ruta al día.
- Diagramas 02 y 06: sin cambios (no hay tablas nuevas).

**8. Pantallas y servicios externos.** Móvil y escritorio, antes de programar:
- Ficha con pestañas y pestaña «Viaje» (con los estados: una parada, lo tiene un lector y sin viaje);
- «Libros cerca»: lista y mapa, zona apagada, sin zona, sin libros, y la lista «sin especificar».

Maquetas en [`docs/diseno/v0.5.0`](../diseno/README.md), aprobadas el 2026-11-29 tras recorrerlas con un caso real: Marta libera el libro en la Ciutadella; un lector sin cuenta lo encuentra en Girona (solo la ciudad) y se lo queda; otro lo captura sin decir dónde; acaba en la estación de Perpinyà; y un miembro de Gràcia ve en «Libros cerca» cuatro libros con punto y dos «sin especificar».

Servicios: ninguno nuevo (OpenStreetMap y Leaflet; PostGIS: `ST_MakeLine`, `ST_Length`, `ST_DWithin`).

**9. ¿Cabe con un ritmo que deje revisar?** En tres tandas, con autonomía entre PRs (una abierta a la vez):
1. #163 por áreas → #167 prueba de los mapas;
2. #170 recorrido → #171 pestaña «Viaje»;
3. #172 libros cerca → #173 «sin especificar» (should) → #34 demo.

**10. ¿Qué pasa en el mundo real sin que la web se entere?** El libro se mueve sin que nadie lo cuente.
- Sin entradas con lugar no hay parada: el viaje une los sitios conocidos en orden, con la línea recta entre ellos (no por carretera).
- Un libro que nadie ha liberado no tiene viaje: estado vacío.
- Cada ubicación lleva asterisco: es la última registrada.

## Dónde mirar con calma

- **Privacidad del viaje:** que el mapa no revele quién tiene el libro ni dónde lo encontró quien se lo quedó.
- **Solo ciudad:** el margen de la lista «sin especificar» y que nunca salgan en la lista con distancia.
- **Km:** que se lean como aproximados cuando hay paradas de solo ciudad.
