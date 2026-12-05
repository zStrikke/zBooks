# 03 · Estados del ejemplar (`BookStatus`)

> **El estado dice quién tiene el libro; el diario guarda qué pasó y dónde.** Refinamiento de la v0.4.0 ([notas](../proceso/notas/2026-11-28-refinamiento-v0.4.0.md)).

```mermaid
stateDiagram-v2
    direction LR
    state capturar <<choice>>

    [*] --> ON_SHELF : registrar
    ON_SHELF --> RELEASED : liberar
    ON_SHELF --> ARCHIVED : retirar (#224)
    ARCHIVED --> RELEASED : liberar
    CAUGHT --> ON_SHELF : reclamar (#132)
    RELEASED --> LOST : 12 meses sin<br/>noticias (#225)
    CAUGHT --> LOST : 12 meses sin<br/>noticias (#225)

    ON_SHELF --> capturar : capturar<br/>(otro)
    RELEASED --> capturar : capturar
    CAUGHT --> capturar : capturar
    ARCHIVED --> capturar : capturar<br/>(otro)
    LOST --> capturar : capturar

    capturar --> ON_SHELF : usuario,<br/>me lo quedo
    capturar --> CAUGHT : invitado,<br/>me lo quedo
    capturar --> RELEASED : ya lo he dejado
```

`ARCHIVED` (retirado, #224) y `LOST` (perdido a los 12 meses, #225) llegan con la v0.6.0. Fuera: la liberación controlada.

## La regla clave

**Se puede capturar en cualquier estado, menos un libro que tengo yo.** El libro físico se mueve diga lo que diga la base de datos: quien tiene la etiqueta en la mano lo ha encontrado.

- Si lo tenía otro usuario (`ON_SHELF`), para él se da por liberado: pasa a «De viaje» en sus libros y le llega el aviso (#133).
- Al capturar se elige **«¿Qué haces con él?»**: *me lo quedo* (una entrada «capturado») o *ya lo he dejado en otro sitio* (dos entradas, «capturado» y «liberado», con el punto donde lo dejó).
- **No se inventan entradas.** Si alguien no cuenta nada, el diario salta de «capturado» a «capturado», y el mapa del viaje (v0.5.0) une los sitios conocidos por orden y se salta los tramos sin ubicación.

## Dónde se sabe que estuvo un libro

| Momento | Ubicación |
|---|---|
| Liberar | Punto concreto, **obligatorio**, con aviso de solo sitios públicos |
| Capturar | Opcional: la ciudad (autocompletada) o un punto concreto |
| Capturar y «ya lo he dejado» | El punto donde lo dejó, obligatorio, como al liberar |

La ubicación es de cada entrada del diario (`journal_entries`), no del libro.

## Casos típicos relatados

### 1. El viaje habitual
Lucía registra *La sombra del viento*: nace en `ON_SHELF`, en su estantería. Lo deja en un banco de la estación de Sants y lo marca como liberado en ese punto: `RELEASED`, sin poseedor. Marcos, que tiene cuenta, lo encuentra y se lo queda: `ON_SHELF` en su estantería. Lucía recibe un email.

### 2. El invitado que lo vuelve a dejar
Ana no tiene cuenta. Encuentra el libro en el tren, escanea el QR, escribe «¡Camino a Girona!» y, como ya lo ha dejado en la biblioteca de Girona, elige *ya lo he dejado* y marca el punto. El diario guarda «capturado» y «liberado», y el libro queda `RELEASED` en la biblioteca.

### 3. El que se olvida de liberarlo
Marcos termina el libro y lo deja en una cafetería sin decir nada: sigue en su estantería (`ON_SHELF`). Jordi lo encuentra y lo captura igual. El libro pasa a la estantería de Jordi; para Marcos se da por liberado y le llega el aviso. El diario: «capturado» (Marcos) → «capturado» (Jordi).

### 4. Cuántas veces lo han capturado
Se cuentan las entradas «capturado» del diario. El estado de `books` es solo un atajo para saber quién lo tiene ahora.

### 5. El libro que vuelve a casa (#224)
Marcos recupera *La sombra del viento* y decide quedárselo. Como lo registró él y lo tiene en su estantería, lo retira de zBooks: `ARCHIVED`, y el diario termina con «Retirado». Lo encuentra en Mis libros, en «Retirados». Si cambia de idea, lo vuelve a liberar desde su ficha (`RELEASED`). Y si alguien encuentra el libro físico, lo captura igual: el viaje sigue tras la marca.

### 6. El libro del que no se sabe nada (#225)
Lucía libera *La sombra del viento* en la estación de Perpiñán. Pasa un año sin una sola entrada en su diario: la tarea de cada noche lo da por perdido (`LOST`), el diario termina con «Perdido · Un año sin noticias.» y deja de salir en «Libros cerca». Lo mismo si lo tenía un invitado (`CAUGHT`): nadie puede liberarlo desde la web. Meses después, alguien lo encuentra en Montpellier y lo captura: «Ha vuelto a aparecer: el viaje sigue.»

## Significado de cada estado

| Estado | Quién lo tiene | Poseedor (`current_holder_id`) |
|---|---|---|
| `ON_SHELF` | Un usuario conocido | El usuario |
| `RELEASED` | Nadie: está en un sitio esperando | `null` |
| `CAUGHT` | Alguien sin cuenta, que no sabemos quién es | `null` |
| `ARCHIVED` | Retirado de zBooks por quien lo registró: fuera de circulación | Quien lo registró (y lo tenía), para que pueda volver a liberarlo |
| `LOST` | Nadie sabe: 12 meses sin noticias estando liberado o con un invitado | `null` |

## Reglas

- Solo el **poseedor actual** puede liberar desde su ficha (Policy), también un libro retirado.
- **Retirar** (#224): solo quien lo registró y con el libro en su estantería; no puede retirar uno que tiene otra persona. Deja la marca final «Retirado» en el diario, sin autor visible (ADR-0010). Un libro retirado no sale en «Libros cerca», no está en la estantería y no se reseña.
- **Perdido** (#225): automático, con la tarea programada de cada noche (`zbooks:mark-lost`). Un libro liberado o en manos de un invitado sin entradas en el diario en 12 meses. En la estantería de un usuario (o retirado) nunca se pierde. Deja la marca final «Perdido», sin autor y solo con la fecha. Repetirla no hace nada nuevo.
- Capturar: cualquiera, con o sin cuenta, menos el poseedor actual.
- Cada transición es una `JournalEntry`. El estado actual es una caché de la última entrada.

## Decisiones del PO

- [x] Se puede capturar en cualquier estado menos uno que tengo yo; al capturar se puede decir dónde se ha dejado (refinamiento de la v0.4.0).

- [x] Un libro liberado se da por perdido tras **12 meses** sin actividad. *Refinamiento de la v0.6.0:* es automático (ya no lo marca el registrador original). *#225:* también uno en manos de un invitado.
