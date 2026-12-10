---
tipo: diario
fecha: 2026-12-04
sesion: 120
iteracion: "6 (v0.7.0)"
---

# #120 — La vista previa de Mi cuenta, con la ficha apaisada (#285)

**Iteración:** 6 (v0.7.0)  ·  **Mejora**

## Hecho
- **#288 fusionada** (#271, «Me ha servido» y 👍).
- **`x-member-card` es ahora el anverso apaisado** (antes, la ficha vertical de la #16), con `live` para la vista previa: la bio y la foto salen de las variables Alpine del formulario. Lo usan el perfil (dentro de la ficha que gira) y Mi cuenta; `profile/partials/card-front` desaparece.
- **Consultas de contenedor** (`@container` y `@xl:`, 36rem, de Tailwind 4) en el anverso y el reverso: la ficha mide su hueco y no la pantalla. Desde 576 px de ficha, la grande (el perfil de escritorio, 600 px); por debajo, la de móvil, también en Mi cuenta (400 px), así que la vista previa corta la bio a 2 líneas como en el móvil.
- **`User::avatarUrl()`**, nuevo, en la ficha, en Mi cuenta y en el avatar de la cabecera. De paso, la foto elegida en Mi cuenta libera la anterior de la memoria (`URL.revokeObjectURL`).
- **De paso:** el borde dorado de la foto salía recortado por el `overflow-hidden` del bloque central (#82); ahora tiene aire.
- **Tests:** dos en `MiCuentaTest` (la vista previa es la ficha apaisada y cambia en vivo) y uno de navegador que escribe en la bio y la ve en la ficha. Capturas en Chromium de Mi cuenta y del perfil.

## Siguiente paso
#286: `/u/{username}` pasa a `/user/{username}`.

---

← [#119 — «Me ha servido» y 👍 (#271)](2026-12-04-119-me-ha-servido-y-271.md) · [#121 — La demo con puntos, niveles e insignias (#272)](2026-12-04-121-la-demo-con-puntos-niveles-e-insignias-272.md) →
