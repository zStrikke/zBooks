---
tipo: diario
fecha: 2026-12-06
sesion: 136
iteracion: "v0.7.x (consolidación)"
---

# #136 — Reportar un error en los datos de un libro (#291, H2)

**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

## Hecho
- **Decidido por el PO:** se reporta en todos los libros, con o sin ISBN.
- **En la ficha** (por ZBID y pública), «Reportar un error» abre el formulario de las maquetas: el motivo fijo «datos erróneos (título, autor o idioma)» y un texto obligatorio de hasta 500 caracteres. El libro va por su `public_id`, nunca por el ZBID.
- **Tabla propia, `details_reports`**, y no `reports`: allí todo gira en torno a ocultar al llegar al umbral (ADR-0021, revisado). Así, quien reportó la nota también puede reportar los datos.
- **Panel:** «Datos erróneos», con el libro, el texto, quién lo reporta y «Marcar como revisado». Corregir desde el panel sigue en #273.
- «Cambiar el estado» enlaza ya a reportar desde la ficha.
- **En el navegador:** el textarea se llama `details`, porque con `body` chocaba con el de la reseña en la misma página. El «Cancelar» de borrar una reseña lleva `data-cancel-delete`, como su confirmación.

## Siguiente paso
#291 terminada. Siguiente: #309, #308 o #328, según diga el PO.

---

← [#135 — Editar un libro: quién corrige qué y cuándo (#291, H1)](2026-12-05-135-editar-un-libro-quien-corrige-que-y-cuando-291.md) · [#137 — Registrar: Open Library fuera de la transacción (#309)](2026-12-06-137-open-library-fuera-de-la-transaccion-309.md) →
