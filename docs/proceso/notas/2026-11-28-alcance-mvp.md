---
tipo: nota
fecha: 2026-11-28
---

# Alcance del MVP (v0.3.0 a v0.5.0)

Refinamiento del 2026-11-28 (#106), tras la retro de la v0.2.0 (diario #041). Las reglas generales están en [CONTRIBUTING §1](../../../CONTRIBUTING.md#alcance-de-una-iteración).

## La frase

> *Registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje.*

**Pregunta filtro:** ¿esto ayuda a que un libro llegue a su siguiente lector?

## Qué entra y qué no

| Versión | Tramo de la frase | Dentro | Fuera |
|---|---|---|---|
| **v0.3.0** Libros y ZBID (#20) | registro un libro, obtengo su ZBID | ZBID (#107, ADR-0015), registrar (#108), Mis libros y ficha (#109), etiqueta PDF con QR (#32), corregir datos (#110), ISBN opcional (#111) | filtros, archivar, portada propia, género |
| **v0.4.0** Ciclo (#21) | lo libero, alguien lo captura | liberar en un punto, capturar con o sin cuenta, diario, privacidad (#33) | liberación controlada y en ZBZ, marcar perdido, moderación |
| **v0.5.0** MVP (#22) | yo veo su viaje | mapa del viaje con km, email cuando capturan tu libro, «Libros cerca» sencillo, datos de demo (#34) | reproducir el viaje, búsqueda, ZBZ, notificaciones en la web |

Todo lo que es API → v0.11.0 (ADR-0007).

## Decisiones del PO

1. **Captura sin cuenta, en su forma más simple.** Quien encuentra un libro puede capturarlo y comentar sin registrarse. Texto corto, sin enlaces ni imágenes; email opcional para reclamarla después. Reclamaciones y spam se afinarán más adelante.
   - Antispam del MVP: el ZBID no se puede adivinar (ADR-0015), límite por IP y por libro, campo trampa y tiempo mínimo de envío.
   - Reclamación: enlace firmado al email que dejó el invitado; al registrarse, la captura pasa a su cuenta.
2. **ISBN opcional.** Registrar funciona sin él y sin Open Library.
3. **«Libros cerca» en su versión sencilla:** los libros liberados en el radio de Mi zona (si está encendida), en lista por distancia y en un mapa con marcadores, con título, distancia aproximada y fecha en franja.
   - La versión completa (agrupar marcadores, filtros, buscar en otro sitio, avisos, zonas por área) es post-MVP.
4. **Post-MVP:** zona de viaje (#19), inglés y catalán (#53) y zona por barrio (#54) pasan al hito «Post-MVP · sin ordenar».

## Después del MVP

Los hitos v0.6.0 a v0.10.0 (admin y reseñas, gamificación, blog y canales, eventos, social) se mantienen, pero **no se tocan ni se reordenan hasta que la frase funcione de principio a fin**. Entonces se revisarán con lo aprendido, junto con el hito Post-MVP.

Lo que ya existe en la web y apunta a ellos (Amigos en el menú, tipos de la campana) se queda desactivado como está: reservar basta.

## Pantallas a diseñar antes de programar (v0.3.0)

Registrar libro · Mis libros (con estado vacío) · Ficha del ejemplar (vista del poseedor y vista pública) · Etiqueta PDF.
