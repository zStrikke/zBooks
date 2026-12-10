---
tipo: diario
fecha: 2026-12-05
sesion: 133
iteracion: "v0.7.x (consolidación)"
---

# #133 — Documentación técnica centrada en el código (#327)

**Iteración:** v0.7.x (consolidación)  ·  **Documentación**

## Hecho
- **Decisión del PO:** la documentación del proyecto es técnica, para programadores y con el código como eje; nada de guía de uso ni manual. Explica el porqué, cómo encajan las piezas y por dónde entrar a leer.
- **Principios** (en `docs/Inicio.md`): enlazar el código, no copiarlo; lo generable (`make panel`) no se escribe a mano; los tests son especificación; se actualiza en la PR que cambia el código.
- **`docs/glosario.md`:** cada palabra del dominio con su nombre en el código y dónde vive (libro, ciclo y diario, viaje y mapa, personas, reseñas y moderación, gamificación y privacidad).
- **`docs/arquitectura/capas.md`:** el recorrido de una petición (con liberar como ejemplo real), el papel de cada capa, lo que queda fuera (antispam, Livewire, Filament, ajustes, comandos, API) y qué vigilan los tests de arquitectura.
- **`docs/modulos/_plantilla.md`** y la nota piloto **`docs/modulos/viaje.md`**: liberar, capturar, reclamar, trazar el viaje y perdidos, con la tabla de transiciones, las restricciones `CHECK` del diario, lo asíncrono, las reglas y dónde se comprueban, los tests y los puntos delicados. Su diagrama de clases sale de `clases-por-flujo/` (el 03 se borra y el índice apunta a la nota).
- **`docs/proceso/`:** el diario, las notas y los aprendizajes se mueven aquí, con los enlaces recalculados por un script. Hook de inicio, `CLAUDE.md`, `CONTRIBUTING.md`, README y guía, al día.
- **Plantilla de PR:** recuerda actualizar la nota del módulo y el glosario.

## Siguiente paso
Resto de módulos (Libros, Geo, Reseñas y moderación, Gamificación, Admin), `contexto.md`, `datos.md`, `transversal/` e `infraestructura/`, en issues propias durante las consolidaciones.

---

← [#132 — Nominatim: los fallos, sin caché ni error 500 (#316)](2026-12-05-132-nominatim-fallos-sin-cache-ni-500-316.md) · [#134 — Maquetas y refinamiento de editar un libro (#291)](2026-12-05-134-maquetas-y-refinamiento-de-editar-un-libro-291.md) →
