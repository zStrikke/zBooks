---
tipo: adr
numero: 23
estado: aceptado
fecha: 2026-12-03
---

# ADR-0023: Efectos secundarios con eventos de dominio y listeners en cola

- **Estado:** Aceptado
- **Fecha:** 2026-12-03
- **Decisores:** PO, Claude

## Contexto

La gamificación (v0.7.0) reacciona a lo que pasa en el ciclo del libro: registrar, liberar, capturar, reclamar una captura, reseñar o perder una reseña. Si las Actions (`RegisterBook`, `ReleaseBook`, `CaptureBook`…) sumaran los puntos y evaluaran las insignias ellas mismas, crecerían con cada efecto nuevo (puntos, insignias, avisos y, más adelante, blog, canales y eventos), y un fallo en los puntos podría tumbar una captura. Además, el PO quiere aprender colas y Redis con zBooks.

## Opciones consideradas

1. **Llamadas directas** desde cada Action a los puntos y las insignias.
2. **Observers de Eloquent** sobre `JournalEntry` o `Review`.
3. **Eventos de dominio** lanzados por las Actions y **listeners en cola**.

## Decisión

Elegimos la **opción 3**.

- Cada Action termina lanzando un evento con nombre de dominio, en pasado (`BookRegistered`, `BookReleased`, `BookCaught`, `CaptureClaimed`, `ReviewPublished`, `ReviewRemoved`), **después de la transacción** (`ShouldDispatchAfterCommit`).
- Los efectos secundarios son listeners con `ShouldQueue` (Redis, contenedor `queue`): puntos, insignias y avisos. Cada uno es idempotente (ADR-0004), porque la cola puede reintentar.
- Los observers de Eloquent se descartan: reaccionan a filas, no a intenciones (un `caught` no sabe si lo hizo un invitado) y se disparan también desde seeders y tests.
- La demo, que crea el diario sin pasar por las Actions, lanza los mismos eventos en síncrono (#272).

## Consecuencias

**Positivas**
- Las Actions no cambian al añadir efectos: blog, canales y eventos reutilizarán el patrón.
- Un fallo en los puntos no deshace una captura; el trabajo se reintenta.
- Se prueba por partes: la Action con `Event::fake()`, el listener con el evento a mano.

**Negativas / riesgos**
- Los puntos llegan unos segundos tarde: el aviso de insignia sale al recargar (Reverb en la v0.8.0).
- Más piezas que seguir: hay que vigilar la cola (`make status`, logs del contenedor `queue`).

## Referencias

- ADR-0004 · RF-27 a RF-29 · #266, #267, #269, #272
- [Diagrama 05 · Secuencia de puntos](../diagramas/05-secuencia-puntos.md)
- Nota del refinamiento de la v0.7.0
