---
tipo: diario
fecha: 2026-12-06
sesion: 145
iteracion: "v0.7.x (consolidación)"
---

# #145 — Las vistas solo pintan (#317)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **`HeaderComposer`** calcula una vez por página las cifras del menú (`ProfileStats`) y Mi zona, que antes se pedían dos veces (menú de escritorio y panel de móvil). Mi zona va en la propiedad `homeZone`, así que Mi cuenta no la vuelve a pedir.
- **`ShowBook`** devuelve lo que quien mira ya ha reportado en la ficha (`reported`, `detailsReported`). La vista de la ficha y el reporte de datos ya no consultan. La pantalla de editar recibe `detailsReported` del controlador.
- **El interruptor de Mi zona** tiene un id fijo en cada sitio (`zone-toggle-menu`, `zone-toggle-panel`), en vez de uno al azar.
- **El aviso de logros** se sigue borrando al verlo, como decidió el refinamiento de la v0.7.0, con un 🔵 Why this way: lo que se pierde es solo el aviso, y marcarlo leído seguiría siendo un efecto en el GET. Con Reverb (v0.8.0) se cerrará con un POST.
- **Tests:** la cabecera pide Mi zona y las cifras una sola vez, los ids fijos, y que ninguna vista consulte la base de datos. `MenuUsuarioTest` olvida Mi zona entre peticiones, porque reutiliza el mismo objeto de usuario.
- **Tras la revisión:**
  - `SetHomeZone` olvida Mi zona del usuario al cambiarla, para que la cabecera no enseñe la de antes.
  - Libros cerca y Mi cuenta usan la misma propiedad: una consulta de Mi zona por página también allí. Mi cuenta la recibe del controlador.
  - Editar solo mira si ya reportaste los datos cuando salen sin campos.
  - **Salió un fallo escondido:** en Mi cuenta, «Zona quitada» nunca se veía, porque estaba dentro de los botones, que sin zona se ocultan. El test del navegador pasaba porque el usuario en memoria aún tenía la zona de antes; al olvidarla, falló. El aviso va ahora fuera de los botones.
  - El test de las vistas dice lo que comprueba: consultas propias, no relaciones leídas como propiedad (esas las cuentan los tests de consultas).
- `capas.md`, con los view composers.

## Siguiente paso
Lo que diga el PO. Quedan en v0.7.x: #311, #318, #320 y las mejoras #293 y #281.

---

← [#144 — Modo estricto de Eloquent (#310)](2026-12-06-144-modo-estricto-de-eloquent-310.md) · [#146 — Controladores coherentes (#311)](2026-12-06-146-controladores-coherentes-311.md) →
