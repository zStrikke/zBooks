---
tipo: diario
fecha: 2026-11-06
sesion: 37
iteracion: "1 (v0.2.0)"
---

# #037 — Menú de usuario en la cabecera (#95)

**Iteración:** 1 (v0.2.0)

## Hecho
- **El avatar abre un menú** (`partials/menu-usuario.blade.php`, Alpine), igual en móvil y escritorio. Se cierra con Escape o al pulsar fuera:
  - «Hola, {username}», libros liberados y capturados (`ProfileStats`, a 0 hasta la v0.3.0) y el estado de Mi zona («activa» o «sin zona», que lleva a la sección);
  - Mi perfil y Mi cuenta;
  - desactivados con su versión: Mis libros (v0.3.0), Mis capturas (v0.4.0) y Amigos (v0.10.0);
  - Cerrar sesión y Dar feedback (desactivado).
- **Campana de notificaciones** junto al avatar (`partials/notificaciones.blade.php`), a petición del PO: «Tus notificaciones» con los tipos que llegarán, desactivados con su versión: mensajes privados (sin versión aún), capturas de tus libros y libros liberados cerca (v0.5.0, épica #22), eventos (v0.9.0) y solicitudes de amistad (v0.10.0).
- **Móvil, a petición del PO (se veía muy apretado):** el avatar pasa a la izquierda de la cabecera y abre un **panel lateral** con el menú de usuario, la navegación y el buscador de ZBID; abajo, Cerrar sesión y Dar feedback. A la derecha queda solo la campana. Sin sesión, la hamburguesa abre el mismo panel con Entrar y Crear cuenta. Se cierra con Escape, la ✕ o tocando fuera, y bloquea el scroll de la página mientras está abierto.
- **Piezas compartidas** (`partials/usuario/{resumen,enlaces,salida}`) y `<x-avatar-mini>`: el desplegable de escritorio y el panel de móvil usan lo mismo.
- La cabecera deja los enlaces sueltos (username, Mi cuenta, Salir). 8 tests nuevos (197 en total).

## Decisiones
- **La zona no es un interruptor:** activar o desactivar la zona no existe como función. Se enseña si hay zona, con aspecto de interruptor, y el enlace lleva a Mi zona para cambiarla.
- **«Capturados»** y no «cazados», como en el resto de la web.

## Aprendido
- Las capturas de las últimas PR salían con el CSS de hace un día: `node_modules` de mi entorno se había quedado sin Vite y `npm run build` fallaba sin que lo viera (lo silenciaba un filtro). La ruta de «Cómo funciona» (#91) se veía bien porque usaba estilos en línea; con el CSS reconstruido sigue igual. A partir de ahora, la salida del build se mira entera.

---

← [#036 — El perfil deja de ser público (#93)](2026-11-06-036-el-perfil-deja-de-ser-publico-93.md) · [#038 — `make descargar-docs` (#97)](2026-11-06-038-make-descargar-docs-97.md) →
