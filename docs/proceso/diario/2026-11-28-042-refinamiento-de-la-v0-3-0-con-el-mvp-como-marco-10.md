---
tipo: diario
fecha: 2026-11-28
sesion: 42
iteracion: "2 (v0.3.0)"
---

# #042 — Refinamiento de la v0.3.0 con el MVP como marco (#106)

**Iteración:** 2 (v0.3.0)

## Objetivo de la sesión
Aplicar la frase del MVP a los hitos v0.3.0 a v0.5.0 y dividir la épica #20 en historias.

## Hecho
- **[Alcance del MVP](../notas/2026-11-28-alcance-mvp.md):** qué entra y qué no en cada versión hasta la v0.5.0.
- **Épica #20 dividida:** #107 (ZBID), #108 (registrar), #109 (Mis libros y ficha), #32 (etiqueta PDF con QR), #110 (corregir datos) y #111 (ISBN, opcional).
- **Épicas #21 y #22 recortadas** al MVP, con lo que queda fuera escrito en cada una.
- **Hito «Post-MVP · sin ordenar»** con #19, #53 y #54.
- **ADR-0015** (formato del ZBID), propuesto.
- Versión `0.3.0-dev`; `cambios-pendientes.md` al día.
- Release v0.2.0: el hito está cerrado, pero la etiqueta y la release las crea el PO desde la web (el entorno de Claude no tiene permiso).

## Decisiones
- **Captura sin cuenta, en su forma más simple** (PO): texto corto, sin enlaces ni imágenes, email opcional para reclamarla. El spam y las reclamaciones se afinan más adelante.
- **El ZBID es la primera barrera contra el spam:** aleatorio, 8 caracteres en Base32 de Crockford (`XXXX-XXXX`), imposible de recorrer. Por eso pasa de detalle de implementación a ADR.
- **ISBN opcional** (PO).
- **«Libros cerca» sencillo en el MVP** (PO): lista por distancia y mapa con marcadores, en el radio de Mi zona.
- **Los hitos de la v0.6.0 en adelante no se reordenan** hasta que la frase funcione; se revisarán con lo aprendido.

## Siguiente paso
Maquetas de la v0.3.0 (registrar, Mis libros, ficha del ejemplar, etiqueta) → #107 (ZBID).

---

← [#041 — Cierre de la iteración 1 y v0.2.0 (#103)](2026-11-28-041-cierre-de-la-iteracion-1-y-v0-2-0-103.md) · [#043 — Maquetas de la v0.3.0 y formato del ZBID (#107)](2026-11-28-043-maquetas-de-la-v0-3-0-y-formato-del-zbid-107.md) →
