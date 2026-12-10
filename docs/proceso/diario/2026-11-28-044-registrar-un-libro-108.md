---
tipo: diario
fecha: 2026-11-28
sesion: 44
iteracion: "2 (v0.3.0)"
---

# #044 — Registrar un libro (#108)

**Iteración:** 2 (v0.3.0)

## Hecho
- **Tablas `works`, `books` y `journal_entries`**, con borrado lógico y restricciones en la base de datos (estados, estados físicos, formato del ZBID).
- **`RegisterBook`**: crea o reutiliza la obra (por ISBN), el ejemplar en `on_shelf` con su ZBID y la entrada «registrado» del diario, todo en una transacción.
- **ISBN**: se acepta con 10 o 13 cifras, con guiones o sin ellos, y se guarda como ISBN-13; el dígito de control se comprueba.
- **Pantallas** según las maquetas: el formulario como ficha de catálogo y el ticket del ZBID por asignar; la ficha del ejemplar, de momento solo para su poseedor.
- «Registrar un libro» en el menú de usuario. Tokens de color `cartulina` y `ficha`.
- 34 tests nuevos (253 en total).

## Decisiones
- **Con ISBN, la obra se comparte y sus datos no cambian** al registrar otro ejemplar: corregirlos es la #110. Sin ISBN, cada ejemplar tiene su propia obra.
- **Si se borra una cuenta, sus libros siguen** (`registered_by` y `current_holder_id` a null): el ZBID no desaparece.
- **La ficha va en `/b/{ZBID}` con guion**, y cualquier otra forma redirige (301). El QR apuntará a `/c/{ZBID}` (#32).
- **Diario mínimo:** solo `registered`; la ubicación y el anonimato llegan con la captura (v0.4.0).

## Problemas / bloqueos
- El aviso general del layout enseñaba la clave interna `book-registered`: el layout tiene una lista de claves que no debe mostrar. Se añadió, pero la lista crece con cada pantalla; si sigue creciendo, conviene que las claves internas tengan un prefijo.

---

← [#043 — Maquetas de la v0.3.0 y formato del ZBID (#107)](2026-11-28-043-maquetas-de-la-v0-3-0-y-formato-del-zbid-107.md) · [#045 — Panel del proyecto (#115)](2026-11-28-045-panel-del-proyecto-115.md) →
