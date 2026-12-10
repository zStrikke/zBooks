---
tipo: diario
fecha: 2026-10-30
sesion: 1
iteracion: "Pre-0 (análisis)"
---

# #001 — Arranque y análisis funcional

**Iteración:** Pre-0 (análisis)  ·  **Duración:** ~1 h

## Objetivo de la sesión
Entender qué es BookCrossing y producir un primer análisis funcional con planificación por iteraciones.

## Hecho
- Investigación de BookCrossing.com: objetivo (biblioteca global) y funcionalidades (BCID, liberar, capturar, diario, OBCZ, rings).
- Documento **Análisis funcional y planificación v1.0** (PDF): 29 RF, RNF, casos de uso, modelo de datos, stack, 9 iteraciones (~14 semanas).

## Decisiones
- Stack base: Laravel 12, MySQL 8, Docker, Livewire 3 + Alpine.js, Tailwind.
- No mezclar Vue y Livewire (Vue + Inertia solo si se quisiera SPA).
- Añadidos aceptados: Redis/Horizon, Leaflet + OSM, Open Library, Meilisearch, Pest/Larastan/Pint, GitHub Actions.

## Siguiente paso
Debatir y afinar funcionalidades antes de empezar a programar.

---

[#002 — Debate de funcionalidades](2026-10-30-002-debate-de-funcionalidades.md) →
