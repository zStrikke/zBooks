---
tipo: diario
fecha: 2026-11-29
sesion: 71
iteracion: "4 (v0.5.0)"
---

# #071 — Refactor a inglés, 4 de 4: tests (#163)

**Iteración:** 4 (v0.5.0)  ·  **Tanda 1**

## Hecho
- Variables, funciones auxiliares (`captureBook()`, `releaseBook()`, `bookOf()`, `startedSecondsAgo()`…) y constantes (`EXACT_TIME`, `ISBN_SHADOW`) de los tests en inglés. Las descripciones `it('...')`, los comentarios y los textos que se comprueban siguen en español.
- `bookOf()` usaba `$book` a la vez como parámetro y como resultado: ahora sus parámetros son `$workAttributes` y `$bookAttributes`.
- Con esto se cierra la #163: no queda código en español fuera de comentarios, descripciones de tests y textos de la interfaz. Los nombres de los ficheros de test (`CapturarLibroTest.php`…) se quedan como están, porque funcionan como descripción del área y aparecen en la documentación (`--filter=CapturarLibro`).

## Siguiente paso
El PO fusiona → #180: Form Requests con sus tests.

---

← [#070 — Refactor a inglés, 3 de 4: PHP (#163)](2026-11-29-070-refactor-a-ingles-3-de-4-php-163.md) · [#072 — Form Requests (#180)](2026-11-29-072-form-requests-180.md) →
