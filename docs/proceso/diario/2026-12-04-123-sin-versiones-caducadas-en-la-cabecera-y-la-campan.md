---
tipo: diario
fecha: 2026-12-04
sesion: 123
iteracion: "v0.7.x (consolidación)"
---

# #123 — Sin versiones caducadas en la cabecera y la campana (#297)

**Iteración:** v0.7.x (consolidación)  ·  **Corrección**

## Hecho
- **Release `v0.7.0` publicada** (#302 fusionada). La épica #24 y el hito, cerrados. Versión `0.7.1-dev`.
- **Versiones caducadas fuera:** «Capturas de tus libros», «Libros liberados cerca» y «Zonas» anunciaban la v0.5.0; ahora dicen «próximamente», igual que «Mensajes privados» (antes «pronto»). Eventos (v0.9.0) y amigos (v0.10.0) se quedan. El pie de la campana cuenta que de momento avisamos por email, si los avisos están activados.
- **Para que no vuelva a pasar:** las versiones anunciadas, en `config/zbooks.php` (`coming_soon`); un test lee la última publicada del CHANGELOG y falla si alguna es igual o anterior (comprobado poniendo eventos en la 0.7.0).
- **Comentarios etiquetados:** decisión del PO tras la retro. «Why this way» y «Good for learning», en el código; «Must see» y «Should see», en el diff de la PR (`CONTRIBUTING.md` §5).

## Siguiente paso
Maquetas de #294 y #295 (PO, en la app). Mientras, #292 (el interruptor de Mi zona sin texto).

---

← [#122 — Cierre de la v0.7.0 y retro de la iteración 6 (#301)](2026-12-04-122-cierre-de-la-v0-7-0-y-retro-de-la-iteracion-6-301.md) · [#124 — Maquetas de #294 y #295](2026-12-05-124-maquetas-de-294-y-295.md) →
