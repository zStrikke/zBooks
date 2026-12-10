---
tipo: diario
fecha: 2026-12-02
sesion: 102
iteracion: "5 (v0.6.0)"
---

# #102 — Retirar un libro de zBooks (#224)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#245 fusionada.** `master` al día y `make post-pull`.
- **Retirar (#224):** quien lo registró, con el libro en su estantería, lo retira desde la ficha («Retirar de zBooks») y lo confirma en `/b/{zbid}/retire`. Action `RetireBook`, `RetireBookRequest` y `BookPolicy::retire`. El diario termina con la marca «Retirado» (tipo `archived`, migración nueva), sin autor visible.
- **Decisión técnica:** el libro retirado **sigue con su poseedor** (quien lo registró). Así volver a liberarlo es el «Liberar» de siempre, sin tocar `ReleaseBook`, y la captura funciona igual. A cambio, «en tu estantería» ya no es solo «ser el poseedor»: `Book::isOnShelfOf()` excluye los retirados (Mis libros, reseñar).
- Mis libros: sección «Retirados». La ficha, tras una captura, dice «Ha vuelto a aparecer: el viaje sigue.». Diagrama 03 al día.
- **Decisión del PO, al probarlo:** retirar no es por deteriorado. Si un libro se estropea, se pierde o alguien se lo queda, nadie lo dice; la gracia es que quien recupera uno suyo pueda sacarlo de circulación por capricho. Textos genéricos («Retirar de zBooks», «Fuera de circulación: fin del viaje.») y la marca final, como la del perdido. Quien lo retiró solo lo vuelve a liberar; los demás, también los invitados, lo capturan. Se aparta de la maqueta en esos textos.
- Probado en Chrome con la extensión: retirar, Mis libros y volver a liberar. Salió un aviso crudo (`book-retired`) en la cabecera: el layout lista los códigos de aviso que no enseña.

## Aprendido
- Un test de las reseñas usaba un estado imposible (`caught` con poseedor). Por eso la regla es «poseedor y no retirado» en lugar de exigir `on_shelf`: lo que se quiere excluir es el retirado.

## Siguiente paso
Visto bueno del PO → `/code-review medium`, PR de la #224 → perdido a los 12 meses (#225).

---

← [#101 — La demo empieza de cero cada vez (#245)](2026-12-02-101-la-demo-empieza-de-cero-cada-vez-245.md) · [#103 — Perdido a los 12 meses (#225)](2026-12-02-103-perdido-a-los-12-meses-225.md) →
