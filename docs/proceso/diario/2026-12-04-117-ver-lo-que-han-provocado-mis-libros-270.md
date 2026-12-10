---
tipo: diario
fecha: 2026-12-04
sesion: 117
iteracion: "6 (v0.7.0)"
---

# #117 — Ver lo que han provocado mis libros (#270)

**Iteración:** 6 (v0.7.0)  ·  **Historia**

## Hecho
- **#283 fusionada** (#269, insignias).
- **`MeasureImpact`** (Action) y **`Impact`** (valor en `app/Books`): lectores (personas distintas con cuenta que capturaron alguno de tus libros, sin ti; un invitado, si reclamó), km (la suma de los viajes, con `JourneyGeometry::kmOfBooksRegisteredBy()`, que ya lleva las paradas de solo la ciudad a su centro) y en circulación (tus libros que no están en tu estantería, ni perdidos ni retirados). Sin datos nuevos.
- **Perfil:** «Lo que han provocado tus libros» con las tres tarjetas de la maqueta, encima del blog. La #82 la recolocará con la ficha apaisada.
- **Ficha del libro** (pública y por ZBID): «Ha llegado a N lectores · ≈ X km» bajo el autor, sin decir quién. `ShowBook` pasa `readers` (`Book::readersCount()`) y los km salen del viaje que ya calculaba. Sin lectores ni viaje, no sale nada.
- **Detalles:** los km del perfil llevan «≈» si alguna parada es de solo la ciudad, como en la ficha; un libro borrado no cuenta en ninguna de las tres cifras; con 0 km (liberado y capturado en el mismo banco) la ficha no enseña los km; y un amigo (#37) leerá «Lo que han provocado sus libros».
- **Tests:** `ImpactTest` (lectores sin ti, invitados al reclamar, varios libros, km y su «≈», libros borrados, en circulación, el perfil con las cifras exactas, el texto para un amigo y la ficha pública y privada, también con 0 km). Capturas en Chromium comparadas con las maquetas.

## Siguiente paso
#82: perfil con la ficha de socio apaisada.

---

← [#116 — Conseguir insignias y enterarme (#269)](2026-12-04-116-conseguir-insignias-y-enterarme-269.md) · [#118 — Perfil con la ficha de socio apaisada (#82)](2026-12-04-118-perfil-con-la-ficha-de-socio-apaisada-82.md) →
