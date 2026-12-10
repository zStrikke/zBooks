---
tipo: diario
fecha: 2026-12-03
sesion: 111
iteracion: "6 (v0.7.0)"
---

# #111 — Avisos con el componente `<x-notice>` (#276)

**Iteración:** 6 (v0.7.0)  ·  **Técnica**

## Hecho
- **#275 fusionada** (#259, avisos en crudo).
- **`<x-notice at="…">`** (`App\View\Components\Notice`): el controlador manda la frase y su sitio con `->with(Notice::at('book', __('…')))`, y la vista pone el componente donde va. Sitios: `book` (ficha), `reviews`, el ancla de cada contenido reportado, y en Mi cuenta `profile`, `password`, `zone`, `zone-toggle` y `notices`.
- **Fuera** las 17 constantes de estado, los `$justX` y los `$flash` de los bloques `@php`, y la clave `report` de los reportes.
- **Nunca se pierde:** el componente apunta en la petición que el aviso ya tiene sitio; si ninguno lo ha pintado, la banda del layout lo enseña (`Notice::banner()`, que también filtra las frases de Fortify de la #259, y enseña las dos si coinciden). Apagar la zona desde el menú de usuario ya se confirma.
- **Contraseña:** respuesta propia de Fortify (`PasswordUpdateResponse`) con el mismo aviso.
- **Arreglos de paso:** «Zona quitada» salía dos veces; la zona ya no hace `scrollIntoView` por el aviso (la redirección lleva `#zone`).
- **Tests:** `NoticeTest` (el componente, la banda de reserva y cada aviso de Mi cuenta, una sola vez), uno de navegador que comprueba que «Zona quitada» se ve, y `seenOnce()` en `tests/Pest.php`. Los de liberar, retirar y reclamar miran el aviso entero, y los que comprobaban que no salía el código en crudo ahora comprueban que no sale la banda (`data-banner`).

## Decisiones
- La lógica de la banda va en el componente, no en un `@php` del layout.
- `followingRedirects()` solo vale para la siguiente petición: en un test con dos, hay que pedirlo en la segunda.

## Siguiente paso
#265: registrar como mucho 3 libros al día, ya con `<x-notice>`.

---

← [#110 — Avisos en crudo en el layout (#259)](2026-12-03-110-avisos-en-crudo-en-el-layout-259.md) · [#112 — Registrar como mucho 3 libros al día (#265)](2026-12-03-112-registrar-como-mucho-3-libros-al-dia-265.md) →
