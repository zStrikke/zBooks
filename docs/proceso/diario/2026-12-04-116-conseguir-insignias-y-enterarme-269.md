---
tipo: diario
fecha: 2026-12-04
sesion: 116
iteracion: "6 (v0.7.0)"
---

# #116 — Conseguir insignias y enterarme (#269)

**Iteración:** 6 (v0.7.0)  ·  **Historia**

## Hecho
- **#282 fusionada** (#268, niveles).
- **`Badge`** (enum, 11 insignias) con los umbrales en `config/zbooks.php` y **`user_badges`** (una por persona y tipo, con `earned_at` y sin el libro, ADR-0010).
- **`BadgeCriteria`** mira si alguien cumple una insignia con lo que ya hay: el diario (capturas, liberaciones, «Perdido» justo antes, comentarios), los km de los libros que registró (`JourneyGeometry::kmOfBooksRegisteredBy()`, nuevo, en una sola consulta), las reseñas que se ven y su zona habitual (`ST_DWithin`).
- **`AwardBadges`** da las que ya cumple, con `insertOrIgnore`: un reintento no la duplica ni repite el aviso. **`CheckBadges`** (listener en cola) decide qué mirar con cada evento: las de quien lo hizo y, si el libro se ha movido, las de quien lo registró.
- **Aviso:** `BadgeEarned` (solo `database`) en la misma banda que el nivel: «Has conseguido la insignia Primer vuelo.» o «…las insignias Primer vuelo y Trotamundos.», en el orden de las insignias.
- **Tests:** `BadgesTest`, una por insignia con umbrales bajos por configuración, más que no se pierden, los invitados y el aviso. `AvisoCapturaTest` cuenta ya solo los emails de la captura.
- Diagrama 05 al día: `CheckBadges` escucha los eventos de dominio, no un `PointsAwarded`.

## Decisiones
- **Capturar un libro que registraste tú no cuenta** para Primera captura, Cazador, Rescatador ni Relevo (como en los puntos).
- **Cronista:** «comentarios en diarios» son las entradas que escribes con texto (comentario al capturar o pista al liberar), sin las ocultas.
- **Crítico** cuenta las reseñas que se ven (y se vuelve a mirar al restaurar una); **Vecino**, libros distintos liberados dentro de tu zona habitual, si está encendida.
- **Relevo** cuenta también capturar y dejarlo en otro sitio en el mismo paso: es pasar el libro, como en los puntos (#267).
- **La vitrina del perfil va en la #82**, que construye el perfil.

## Siguiente paso
#270: ver lo que han provocado mis libros.

---

← [#115 — Subir de nivel (#268)](2026-12-04-115-subir-de-nivel-268.md) · [#117 — Ver lo que han provocado mis libros (#270)](2026-12-04-117-ver-lo-que-han-provocado-mis-libros-270.md) →
