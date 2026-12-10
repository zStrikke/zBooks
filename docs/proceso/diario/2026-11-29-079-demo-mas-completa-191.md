---
tipo: diario
fecha: 2026-11-29
sesion: 79
iteracion: "4 (v0.5.0)"
---

# #079 — Demo más completa (#191)

**Iteración:** 4 (v0.5.0)  ·  **Tanda 3**

## Hecho
- A petición del PO, la demo pasa de servir para enseñar la maqueta a servir para probar a mano. Datos fijos, sin azar:
  - **50 sitios reales** (`DemoPlaces`): Gràcia, Eixample, Ciutat Vella, Sants, Sarrià, Poblenou y Horta, y para los viajes largos Girona, Sabadell, Madrid, València, Perpiñán o París.
  - **10 personas y 48 libros** (`DemoBooks`): 20 liberados dentro de la zona de Ana (unos justo dentro del radio), 11 por el resto de la ciudad, 12 viajes y 5 sin liberar.
  - **Variantes del viaje:** km cortos (3 km por el Eixample), Madrid y València (805 km), París (≈ 841 km), tres paradas sin sitio seguidas, una al principio y otra al final, solo ciudad seguidas (en manos de un lector), uno que vuelve a su banco de salida, uno en una estantería y capturas de invitados.
  - **Variantes de «Libros cerca»:** Ana (2,5 km, 23 libros), Carla (500 m, 5), Jordi (10 km, 34), Pau (Poblenou, 3), Marcos (apagada) y Lucía (sin zona).
- El estado de cada libro sale del último paso: liberado, en la estantería de quien lo capturó o, si fue un invitado, en manos de un lector. Así no se puede escribir uno incoherente.
- `zbooks:demo` termina con una guía: qué enseña cada persona.
- Tests: siete en total (la guía de «Libros cerca», las variantes del viaje, repetirlo, no tocar datos de verdad y producción).

## Siguiente paso
El PO fusiona → cierre de la v0.5.0.

---

← [#078 — Falta `ext-sockets` en Docker (#189)](2026-11-29-078-falta-ext-sockets-en-docker-189.md) · [#080 — Plantilla «Propuesta» (#193)](2026-11-30-080-plantilla-propuesta-193.md) →
