---
tipo: diario
fecha: 2026-11-29
sesion: 78
iteracion: "4 (v0.5.0)"
---

# #078 — Falta `ext-sockets` en Docker (#189)

**Iteración:** 4 (v0.5.0)  ·  **Tanda 3**

## Hecho
- El PO vio fallar `make post-pull` en `composer install`: `pestphp/pest-plugin-browser` (#184) exige `ext-sockets`, y la imagen de Docker no la tiene. Añadida a `docker/php/Dockerfile` y a `PHP_EXTENSIONS` de la CI.
- Test nuevo (`ExtensionesPhpTest`): cada `ext-*` de `composer.json` y `composer.lock` tiene que estar en la imagen y en la CI, salvo las que trae PHP de serie. Lo vi fallar sin el arreglo.

## Aprendido
- La CI y mi entorno traían la extensión sin pedirla, así que ninguno de los dos podía ver el fallo. Al añadir una dependencia, hay que mirar sus `ext-*`, y ahora lo hace el test.

## Siguiente paso
El PO fusiona y ejecuta `make post-pull`: reconstruye la imagen porque cambia `docker/`. Después, cierre de la v0.5.0.

---

← [#077 — Demo de Barcelona (#34)](2026-11-29-077-demo-de-barcelona-34.md) · [#079 — Demo más completa (#191)](2026-11-29-079-demo-mas-completa-191.md) →
