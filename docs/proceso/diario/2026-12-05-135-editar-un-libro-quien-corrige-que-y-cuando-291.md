---
tipo: diario
fecha: 2026-12-05
sesion: 135
iteracion: "v0.7.x (consolidación)"
---

# #135 — Editar un libro: quién corrige qué y cuándo (#291, H1)

**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

## Hecho
- **ADR-0024**, que sustituye a ADR-0017 en lo que toca a editar. Sin ISBN, quien registró el libro corrige el título, el autor, el idioma y la nota en los 5 minutos siguientes; con ISBN, solo la nota. El estado lo cambia siempre quien tiene el libro.
- **Una sola regla:** `UpdateBook::editableFields()`. La Form Request valida solo esos campos, la Action descarta el resto y la vista enseña solo esos campos. `BookPolicy` gana `correct` y `edit`.
- **Dos pantallas**, como en las maquetas: «Corregir datos», con «Te quedan N minutos», y «Cambiar el estado», con los datos sin campos. En la ficha, el botón dice cuál toca. Si los 5 minutos pasan con el formulario abierto, se avisa en vez de guardar a medias.
- **`HasEditWindow`:** los minutos de las reseñas y los de los libros salen del mismo trait.
- El enlace «¿Ves un error? Repórtalo» de «Cambiar el estado» espera a H2, que es quien crea ese reporte.

## Siguiente paso
H2 de #291: reportar un error en los datos. Antes, decidir con el PO si también se reportan los libros con ISBN.

---

← [#134 — Maquetas y refinamiento de editar un libro (#291)](2026-12-05-134-maquetas-y-refinamiento-de-editar-un-libro-291.md) · [#136 — Reportar un error en los datos de un libro (#291, H2)](2026-12-06-136-reportar-un-error-en-los-datos-291.md) →
