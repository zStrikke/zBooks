---
tipo: diario
fecha: 2026-11-28
sesion: 48
iteracion: "2 (v0.3.0)"
---

# #048 — Corregir los datos de un libro (#110)

**Iteración:** 2 (v0.3.0)

## Hecho
- **`/b/{ZBID}/edit`** y `PATCH /b/{ZBID}`, solo el poseedor: título, autor, idioma, estado y nota. «Corregir datos» se activa en la ficha y vuelve a ella con «Datos corregidos».
- **`UpdateBook`**: sin ISBN corrige título, autor, idioma, estado y nota; con ISBN, solo el estado y la nota (ADR-0017). El formulario enseña entonces los datos de la obra sin campos para editarlos.
- **Los campos del formulario, en un parcial** (`books/partials/campos`) que comparten registrar y corregir.
- 12 tests nuevos (305 en total).

## Decisiones
- **Sin maqueta nueva:** es el formulario de registrar, ya validado, con lo que hay ahora y el ticket del ZBID con «No cambia».
- **El ISBN manda** (PO, ADR-0017): con ISBN, los datos son de la obra y no se corrigen desde un ejemplar. La primera versión de la PR separaba el ejemplar en una obra propia; se descartó tras debatirlo, porque rompía el vínculo con el ISBN y dejaba escribir el mismo título de mil formas.
- **Lo que queda pendiente:** hasta la #111, los datos de una obra con ISBN son los que escribió quien la registró primero. Cambiar el ISBN de un ejemplar mal registrado va al backlog (#121).

---

← [#047 — Etiqueta para imprimir con su QR (#32)](2026-11-28-047-etiqueta-para-imprimir-con-su-qr-32.md) · [#049 — Autocompletar por ISBN con Open Library (#111)](2026-11-28-049-autocompletar-por-isbn-con-open-library-111.md) →
