---
tipo: diario
fecha: 2026-11-29
sesion: 77
iteracion: "4 (v0.5.0)"
---

# #077 — Demo de Barcelona (#34)

**Iteración:** 4 (v0.5.0)  ·  **Tanda 3**

## Hecho
- `php artisan zbooks:demo` (`make demo`), separado de `db:seed` y rechazado en producción. Ejecuta `DemoSeeder` dentro de una transacción.
- **Personas ficticias:** `demo_ana`, `demo_marcos`, `demo_lucia` y `demo_jordi`, con emails `@demo.zbooks.test` (dominio reservado) y la contraseña `demo-zbooks`. Ana tiene la zona en la plaça del Sol (Gràcia, 2,5 km).
- **Nueve libros reales** (título y autor, sin ISBN ni portada para no inventar datos ni salir a internet) con viajes inventados por sitios reales:
  - cinco liberados por Gràcia, que llenan «Libros cerca»;
  - el de la maqueta, de la Ciutadella a Perpiñán pasando por Girona y una parada sin sitio;
  - uno en la estantería de Ana;
  - uno en manos de un lector, en Tarragona;
  - uno sin liberar.
- Fechas de hace 1 a 100 días: las recientes salen con franja y las de más de 30 días, solo con la fecha.
- **Se puede repetir:** borra la demo anterior por el dominio del email, en el orden de las claves foráneas, y la rehace. Lo demás no se toca: las obras solo se borran si nadie más las usa.
- Cinco tests (el de producción, en `critico`).
- **Fuera:** las zonas ZBZ de la issue, que no existen en el modelo del MVP.

## Siguiente paso
El PO fusiona → cierre de la v0.5.0 (CHANGELOG `0.5.0`, versión, retro y hito).

---

← [#076 — Libros cerca (#172)](2026-11-29-076-libros-cerca-172.md) · [#078 — Falta `ext-sockets` en Docker (#189)](2026-11-29-078-falta-ext-sockets-en-docker-189.md) →
