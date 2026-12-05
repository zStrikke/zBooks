---
tipo: adr
numero: 22
estado: aceptado
fecha: 2026-12-01
---

# ADR-0022: Identificador público del ejemplar, separado del ZBID

- **Estado:** Aceptado (2026-11-30, PO)
- **Fecha:** 2026-12-01
- **Decisores:** PO, Claude

## Contexto

La ADR-0015 hace del ZBID la prueba de tener el libro en la mano: solo lo conoce quien sostiene el ejemplar, y por eso se puede capturar sin cuenta (#131).

Pero la ficha del ejemplar iba por ZBID (`/b/{zbid}`) y lo enseñaba. Desde «Libros cerca» (#172) cualquiera abría la ficha de un libro liberado, leía su ZBID y lo capturaba desde casa con «Lo he encontrado», sin ir a por él (#230). La barrera ya no servía.

## Opciones consideradas

1. **Ocultar el ZBID en la ficha y dejar la URL por ZBID:** el código seguiría en la barra del navegador y en los enlaces.
2. **Vía A: dos entradas.** Una ficha pública por un identificador público, de solo lectura, y la vista por ZBID con las acciones. El ZBID viaja en la URL de cada acción, sin estado en sesión.
3. **Vía B: la ficha pública y, al escribir el ZBID, guardarlo en sesión** para habilitar las acciones. Añade estado y caducidades sin ganar nada sobre la A.

## Decisión

Elegimos la **opción 2** (PO, 2026-11-30):

- Cada ejemplar tiene un **`public_id`**: un ULID único, generado al crearlo y sin relación con el ZBID.
- **Ficha pública** en `/books/{public_id}` (y su pestaña `/journey`): solo lectura, sin el ZBID en el HTML, los atributos ni el JSON, y sin acciones, ni siquiera para quien lo tiene. En lugar de «Lo he encontrado», «¿Lo tienes en la mano?» lleva al buscador de ZBID. Mismo límite de intentos que el buscador.
- **Vista por ZBID** en `/b/{zbid}`, la del QR y la del buscador: enseña el código y las acciones según los permisos. Las acciones siguen colgando de `/b/{zbid}/…`.
- Los listados públicos («Libros cerca») enlazan a la ficha pública. Lo del dueño (Mis libros, avisos por email, reclamar) va a la vista por ZBID: él ya tiene el código.

## Consecuencias

**Positivas**
- El ZBID vuelve a ser una prueba de posesión: desde la web no se puede leer.
- Sin estado en sesión: cada URL dice por sí sola qué puede hacer quien la abre.

**Negativas / riesgos**
- Dos URL por ejemplar. Hay que elegir bien cuál enlazar en cada pantalla nueva: **una pantalla pública que enseñe un libro nunca usa el ZBID**. Un test del grupo `critico` lo comprueba en la ficha pública y en «Libros cerca».
- La URL pública no es bonita (26 caracteres). Se puede añadir un slug como adorno más adelante.

**Seguimiento**
- API v1 (v0.11.0): los recursos públicos del ejemplar identifican por `public_id` y nunca incluyen el ZBID (con Resources o `$hidden`, no filtrando a mano).

## Referencias

- ADR-0010 (privacidad del ciclo), ADR-0015 (formato del ZBID)
- #230, #131, #172

## Revisiones

- **2026-12-01 (#223, PO):** «sin acciones» se refiere a las del ciclo del libro, las que piden el ZBID (capturar, liberar, corregir, etiqueta, reseñar). **Reportar** sí está en la ficha pública: no pide tener el libro, solo ser miembro verificado, y sus rutas van por el contenido (`/reports/{review|entry}/{id}` y, para la nota, `/reports/note/{public_id}`), nunca por el ZBID.
