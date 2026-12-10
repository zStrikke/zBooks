---
tipo: diario
fecha: 2026-11-29
sesion: 74
iteracion: "4 (v0.5.0)"
---

# #074 — Recorrido y kilómetros (#170)

**Iteración:** 4 (v0.5.0)  ·  **Tanda 2**

## Hecho
- `TraceJourney` lee el viaje del diario sin guardar nada (ADR-0018). Devuelve un `Journey` con sus paradas (`JourneyStop`), la línea y los km.
- **Paradas:** liberaciones y capturas, en orden y numeradas (también las que no tienen sitio, como en la maqueta). Cada una lleva qué pasó, el sitio, si es punto o ciudad, la fecha en franja y el tramo desde la anterior con sitio. Nunca quién (ADR-0010).
- **PostGIS** (`JourneyGeometry`): la línea con `ST_MakeLine`, los km totales con `ST_Length` sobre `geography` y cada tramo con `ST_Distance` y `LAG()`. En línea recta y sobre el esferoide.
- **Casos:** sin liberar no hay viaje; con una parada, ni línea ni km; la captura sin sitio sale pero no suma; con una parada de solo la ciudad, los km son aproximados («≈»); con el libro en una estantería, acaba en la última parada conocida.
- Nueve tests contra PostGIS (cuatro en el grupo `critico`), primero en rojo. Comprobado con Barcelona → Girona → ? → Perpiñán: 84 + 80 km.

## Aprendido
- Con el plugin de navegador instalado, Pest deja el servidor de Playwright vivo y una tubería (`| tail`) se queda esperando. Hay que redirigir la salida a un fichero.

## Siguiente paso
El PO fusiona → #171: pestaña «Viaje» en la ficha.

---

← [#073 — Mapas en el navegador (#167)](2026-11-29-073-mapas-en-el-navegador-167.md) · [#075 — Pestaña «Viaje» (#171)](2026-11-29-075-pestana-viaje-171.md) →
