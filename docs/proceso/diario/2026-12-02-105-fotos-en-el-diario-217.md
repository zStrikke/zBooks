---
tipo: diario
fecha: 2026-12-02
sesion: 105
iteracion: "5 (v0.6.0)"
---

# #105 — Fotos en el diario (#217)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#226 fusionada** (PR #250). `master` al día y `make post-pull`.
- **Refinamiento corto con el PO** (comentario en la issue): pasa de Post-MVP a la v0.6.0. Foto al liberar y al capturar, una por entrada, solo miembros verificados. La de una liberación también sale en «Dónde está». Sin el punto exacto, avisa de que la foto puede enseñar el sitio.
- **Maquetas aprobadas** en el lienzo (filas «#217 · Fotos en el diario»): liberar, capturar (me lo quedo con solo la ciudad; ya lo he dejado), la ficha con fotos y, a petición del PO, la **foto ampliada**: la miniatura la abre en un `<dialog>` con un título que la abre en una pestaña nueva.
- **Código:** lo común sale de la reseña. `HasPhoto` (modelos), `PhotoUpload` y `Photo` (`app/Images`), `AcceptsPhoto` (Form Requests), `PhotoController` (reseñas y entradas) y el parcial `photo-field`. El componente `<x-photo>` (miniatura y foto ampliada) también lo usan las reseñas.
- Al capturar, la foto va con la entrada que dice dónde está ahora el libro: con «Ya lo he dejado», la liberación. Un invitado o un miembro sin verificar no ve el campo y, si la manda, se ignora.
- Una entrada con solo foto también se puede reportar (`ReportRequest`).
- **`/code-review medium`:** una entrada con solo foto, oculta o reportada, habla de la foto y no de un comentario (también el aviso al autor); el aviso de privacidad ya no parpadea al volver de un error; el diario usa `div` donde ahora caben la foto y su diálogo; `CaptureBook` vuelve a funciones de 20 líneas. Las URLs por id se quedan así por decisión del PO.
- Maquetas exportadas a `docs/diseno/v0.6.0` (HTML estático y PNG con el Chromium de `make navegador`).
- Probado en Chrome con `demo_ana`: liberado VE60-NAKQ con foto, «Dónde está» con la miniatura y la foto ampliada.

## Siguiente paso
Visto bueno del PO → `/code-review medium`, PR de la #217 → cambiar o quitar la foto al corregir la reseña (#249).

---

← [#104 — Imagen en la reseña (#226)](2026-12-02-104-imagen-en-la-resena-226.md) · [#106 — Cambiar o quitar la foto al corregir la reseña (#249)](2026-12-02-106-cambiar-o-quitar-la-foto-al-corregir-la-resena-249.md) →
