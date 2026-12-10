---
tipo: diario
fecha: 2026-12-06
sesion: 148
iteracion: "v0.7.x (consolidación)"
---

# #148 — Docker en desarrollo (#318)

**Iteración:** v0.7.x (consolidación)  ·  **Técnica**

## Hecho
- **Puertos solo en el propio equipo:** web, PostgreSQL, Mailpit y Vite se publican en `127.0.0.1`. Antes, cualquiera de la misma red llegaba a PostgreSQL (`zbooks` / `secret`) y a los emails de Mailpit. 🟢 Good for learning en `docker-compose.yml`.
- **Mailpit con versión fija** (`v1.33`), como `nginx`, `postgis` y `redis`. Antes corría la 1.33.0; la etiqueta trae ahora la 1.33.1, un parche de la misma versión.
- **PHP en UTC**, como la app (`config/app.php`). Laravel ya fijaba la suya; un `date()` fuera de Laravel usaba Madrid.
- **`ComposeMap`** (el mapa de contenedores del panel de desarrollo) entiende ahora la IP delante del puerto.
- **Comprobado en el PC del PO:** imagen reconstruida y contenedores recreados; la web, Mailpit, Vite y `make psql` responden en `localhost`, y PHP y la app dicen UTC. Los datos (volúmenes) no se tocan.
- **README:** desde otro dispositivo de la red ya no se llega.

## Siguiente paso
Cerrar la consolidación v0.7.x: quedan las mejoras #293 y #281, sin refinar.

---

← [#147 — Detalles de la revisión de código (#320)](2026-12-06-147-detalles-de-la-revision-320.md) · [#149 — Maquetas y refinamiento: el género y la ficha para imprimir (#281, #293)](2026-12-06-149-maquetas-del-genero-y-la-ficha-281-293.md) →
