---
tipo: diario
fecha: 2026-11-28
sesion: 60
iteracion: "3 (v0.4.0)"
---

# #060 — El ciclo entero en un test y maquetas al día (#151)

**Iteración:** 3 (v0.4.0)  ·  **Cierre**

## Hecho
- **`CicloCompletoTest`** (crítico): la frase del MVP de punta a punta. Lucía registra y libera → un invitado lo captura con su email y lo reclama al hacerse cuenta → lo vuelve a liberar → Marcos lo captura y lo deja en otro sitio. Comprueba estados, el diario en orden, a quién llegan los avisos, que en público no hay nombres ni horas y los perfiles.
- **Maquetas al día** en el lienzo y en `docs/diseno/v0.4.0`: captura con un solo «dónde», el email del invitado solo con «Me lo quedo», reclamar sin el caso de «la captura sin el libro» y fechas con franja.
- 424 tests; 125 críticos.

## Siguiente paso
Prueba manual del PO con el guion de la PR → retro de la iteración 3 → cierre de la v0.4.0.
- **De paso (PO):** fuera «Cómo funciona» de la cabecera; sigue en la portada y en el pie.
- **Mapa de la ciudad (#153):** al elegir la ciudad al capturar, un mapa pequeño con su círculo. El radio (3 km) vive ahora en `App\Books\CityArea`, compartido con la ficha.
- **Email en el registro (#155):** el enlace para reclamar lleva el email cifrado; «Crear una cuenta» lo pasa al registro, que lo descifra para rellenar el campo y avisa de que no se guarda. Nunca en claro en una URL, ni en la base de datos ni en la sesión.
- **Restos de versiones pasadas (#137):** la portada ya deja registrar el primer libro; fuera «Mis capturas» del menú (lo capturado está en Mis libros) y el «próximamente en la 0.4.0» de registrar.

---

← [#059 — Reclamar una captura (#132)](2026-11-28-059-reclamar-una-captura-132.md) · [#061 — Análisis funcional v1.6 (#136)](2026-11-28-061-analisis-funcional-v1-6-136.md) →
