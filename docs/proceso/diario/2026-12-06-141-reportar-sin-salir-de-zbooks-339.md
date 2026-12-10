---
tipo: diario
fecha: 2026-12-06
sesion: 141
iteracion: "v0.7.x (consolidación)"
---

# #141 — Reportar sin salir de zBooks (#339)

**Iteración:** v0.7.x (consolidación)  ·  **Bug**

## Hecho
- **`App\Http\BackToPage`:** vuelve a la página de donde venía, en el contenido, solo si es una página de ese libro en zBooks (mismo servidor y su `public_id` o su ZBID en la ruta); si no, a su ficha pública. Compara el servidor y no el esquema, porque tras un proxy que termine el TLS no coincidirían. Sale de `StoreDetailsReportRequest::backTo()` (#291), que ahora la usa.
- **`ReportController`** también la usa al reportar y al retirar, y `ReportRequest` cuando el motivo no vale. Antes redirigía a lo que dijera el `Referer`, aunque fuera de otro sitio.
- **De paso:** se quita el ancla que trajera la página antes de poner la del contenido. Antes quedaban dos (`…#algo#review-5`).
- **Tests:**
  - un `Referer` de otro sitio, al reportar, al retirar y con un motivo que no vale;
  - solo el dominio, u otro libro, van a la ficha pública;
  - desde la ficha pública, su viaje o la ficha por ZBID, se vuelve a ella.

## Siguiente paso
#338 (portada e idioma de Google Books cuando Open Library no los tiene).

---

← [#140 — Google Books de respaldo de Open Library (#328, PR 2 de 2)](2026-12-06-140-google-books-de-respaldo-328.md) · [#142 — Portada e idioma de Google Books cuando faltan (#338)](2026-12-06-142-portada-e-idioma-de-google-books-338.md) →
