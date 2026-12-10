---
tipo: diario
fecha: 2026-12-04
sesion: 118
iteracion: "6 (v0.7.0)"
---

# #118 — Perfil con la ficha de socio apaisada (#82)

**Iteración:** 6 (v0.7.0)  ·  **Historia**

## Hecho
- **#284 fusionada** (#270, repercusiones).
- **Ficha apaisada** (`profile/partials/card*`): anverso con foto, nombre, nivel y número de nivel, bio (cortada a 2 o 3 líneas), número de socio y firma; reverso con el registro de insignias (mes, nombre y sello). Gira con Alpine y CSS 3D (`[transform-style:preserve-3d]`, `[backface-visibility:hidden]`), sin animación con `motion-reduce`, y `aria-hidden` en la cara que no se ve. En el reverso, a partir de 6 insignias, dos columnas; en móvil caben 4, las últimas, y «y N más en la vitrina».
- **«Tu nivel»** con `App\Users\LevelProgress` (puntos hacia el siguiente, de 0 a 100) y la escalera con el nivel actual marcado. `Level::number()` y `Level::next()`, nuevos. Los puntos y la barra, solo para su dueño.
- **La vitrina:** solo las conseguidas, con su sello (`Badge::icon()`, un dibujo por insignia) y el mes. Sin ninguna, cómo llega la primera.
- **Maquetación:** una rejilla con el orden de la maqueta en móvil (ficha, lo que han provocado, nivel, vitrina, nota) y en escritorio (ficha y nivel; lo que han provocado y la nota; vitrina), con `contents` para la fila del medio.
- **Las cifras** de registrados, liberados y capturados se quedan bajo la ficha (el PO las quiere aunque la maqueta no las tenía). El **sello de alta** también se queda, en el anverso (componente `x-member-stamp`, compartido con la ficha de Mi cuenta). **Fuera del perfil**: el hueco del blog (vuelve con la v0.8.0).
- **Tests:** `ProfileCardTest` (anverso, reverso con el mes y sin el día, sin insignias, el giro accesible, el nivel y la escalera, el nivel más alto, la barra entre 0 y 100, lo que ve otra persona y la vitrina) y uno de navegador que da la vuelta a la ficha. `PerfilTest`, al día. Capturas en Chromium, anverso y reverso, en móvil y escritorio.

- **Accesibilidad y bordes:** el `<h1>` de la página va fuera de la ficha (oculto a la vista), para que no desaparezca al girarla; el nombre se corta a una línea en móvil; en el reverso móvil caben 3 insignias y «y N más en la vitrina»; a quien no es el dueño le sale la nota de privacidad de siempre.
- **Tests:** las ayudas que comparten varios ficheros (`newBook`, `releaseAt`, `catchIt`, `inLisbon`, `profileSeenByOther`) pasan a `tests/Pest.php`, para que cada fichero funcione también solo.
- **Issues nuevas:** #285 (la vista previa de Mi cuenta, con la ficha apaisada) y #286 (rutas con palabras completas en inglés: `/user/{username}`; `/b/` por decidir; `/c/` se queda por los QR impresos).

## Decisiones
- «Tus reseñas han ayudado a N personas» llega con los likes (#271).
- La barra de «Tu nivel» va de 0 al umbral del siguiente («62 / 120 puntos»), como en la maqueta, no desde el umbral del nivel actual.
- La vista previa de la ficha en Mi cuenta pasará a la apaisada (#285).

## Siguiente paso
#271: «Me ha servido» y 👍.

---

← [#117 — Ver lo que han provocado mis libros (#270)](2026-12-04-117-ver-lo-que-han-provocado-mis-libros-270.md) · [#119 — «Me ha servido» y 👍 (#271)](2026-12-04-119-me-ha-servido-y-271.md) →
