---
tipo: diario
fecha: 2026-12-02
sesion: 104
iteracion: "5 (v0.6.0)"
---

# #104 — Imagen en la reseña (#226)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#225 fusionada** (PR #248). `master` al día y `make post-pull` (el scheduler arranca con `make up`).
- **Foto en la reseña (#226):** opcional y solo al publicarla, con el aviso de la maqueta. `ReviewPhoto` (en `app/Books`) la reduce a 1200 px el lado largo, sin ampliarla, y la guarda en WebP. Lo común con el avatar (leerla derecha según el EXIF, codificar en WebP sin metadatos) pasa a `App\Images\UploadedImage`.
- **Disco privado y ruta propia** (`/reviews/{id}/photo`): la foto se ve solo mientras la reseña se ve. Borrada u oculta, 404, salvo a quien modera, que la ve en el detalle del reporte. Con el disco público, el enlace seguiría funcionando después de ocultarla.
- `ReviewBook` procesa la foto antes de la transacción y la borra si la reseña no se crea (p. ej., ya la había reseñado). Borrar la reseña definitivamente borra la foto (`forceDeleted`); el soft delete la conserva para moderar.
- **Previsualización** (la pidió el PO al probarla): al elegir la foto se ve la miniatura en el propio navegador (Alpine + `URL.createObjectURL`, sin subirla) con «Quitar foto». Dos tests de navegador nuevos, uno que publica con foto de punta a punta.
- **Dónde va la foto** (el PO lo planteó al probarla): ¿en la captura en vez de en la reseña? Se queda en la reseña, como en el refinamiento: la reseña es la opinión del ejemplar, y la foto enseña cómo está. La del sitio, en el diario, es la #217 (Post-MVP), con más riesgo de privacidad. Para reforzarlo, el campo invita a enseñar el ejemplar («Enséñanos tu ejemplar») y el campo de fichero del navegador («No file chosen») pasa a ser un botón con una cámara. Se aparta de la maqueta solo en eso.
- **`/code-review medium`:** una foto que pasa la validación pero GD no puede leer (cabecera buena, datos rotos; un WebP animado) daba un 500: ahora es un error del campo (`UnreadableImage`). Con el libro borrado, la foto ya no se sirve. Caché del navegador de 5 minutos en vez de una hora, y «Quitar foto» también aparece si lo elegido no es una imagen.
- Fuera de esta PR: cambiar o quitar la foto al corregir la reseña → #249, la siguiente.
- Probado en Chrome con `demo_ana`: foto de 3000×2000 → miniatura de 120×90 como en la maqueta y foto entera en 1200×800.

## Aprendido
- Pest no ejecuta el closure de un dataset si el parámetro del test está tipado como `Closure`: se pasa tal cual.
- Clases nuevas de Tailwind en una vista → `make assets` (sin Vite en marcha no aparecen).

## Siguiente paso
Fusionar la #226 → imágenes en el diario (#217, la siguiente por decisión del PO; está en Post-MVP: hito, refinamiento corto y maqueta antes de programarla) → cambiar o quitar la foto al corregir la reseña (#249).

---

← [#103 — Perdido a los 12 meses (#225)](2026-12-02-103-perdido-a-los-12-meses-225.md) · [#105 — Fotos en el diario (#217)](2026-12-02-105-fotos-en-el-diario-217.md) →
