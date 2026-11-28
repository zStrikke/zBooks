# Cambios pendientes para la próxima versión del análisis

Lista de lo que cambia respecto al [análisis funcional vigente](analisis-funcional.md) (v1.5). Se va llenando durante las iteraciones y se vacía al publicar la siguiente versión: entonces pasa a la página «Cambios en la versión X» del documento.

Cada línea indica la sección afectada y la decisión que lo justifica (ADR, issue o diario).

## Pendientes

- **2. Alcance / 5. RF-05 (zona):** el usuario elige la precisión: geolocalización, punto en el mapa o buscador de direcciones, redondeado a ~250 m, con radio de 0,5 a 25 km; o barrio/ciudad del catálogo (#54). La zona se puede apagar sin borrarla. ADR-0013 · #18 · #54 · #99.
- **10. Modelo de datos:** `user_zones` con `kind`, `mode` y `source`; nueva tabla `areas`. ADR-0013 · diagrama 06.
- **11. Stack:** Fortify con pantallas propias en lugar de Breeze; `spatie/laravel-permission` y `laravel-magellan` confirmados. ADR-0012.
- **15. Planificación:** #14 y #19 pasan a la v0.3.0 (la #17, Mi cuenta, volvió a la v0.2.0); la #43 se divide (base en español en la v0.2.0; inglés, catalán y selector en la v0.3.0, #53); zona por barrio o ciudad en la v0.3.0 (#54). Diario #018.
- **1. Objetivos / nuevo apartado:** métrica principal del producto: **libros capturados al mes**. Diario #018.
- **5. RF-01:** reglas de username (conserva mayúsculas al mostrarse, único sin distinguirlas, nombres reservados, no editable de momento) y contraseña estándar de Laravel. #10.
- **5. RF-03 (perfil):** el perfil deja de ser público: solo lo ve el propio miembro, y sus amigos cuando llegue la #37. ADR-0010 · #93.
- **11. Stack:** las pantallas de cuenta usan Blade y Alpine, no Livewire; mapas con Leaflet y OpenStreetMap, geocodificación con Nominatim desde el servidor. #69 · ADR-0014.
- **11. Stack / idiomas:** los textos de la web se escriben en inglés y se traducen (`lang/es.json`). #43.
- **15. Planificación:** la API v1 pasa a su propio hito (v0.11.0). ADR-0007 · #74.
- **2. Alcance / 15. Planificación:** el MVP se define en una frase (registrar, liberar, capturar, seguir el viaje) y lo demás queda fuera hasta completarlo. Alcance de la v0.3.0 a la v0.5.0 recortado; zona de viaje, idiomas y zona por barrio al hito Post-MVP. [Alcance del MVP](../notas/2026-11-28-alcance-mvp.md) · Diario #041 y #042.
- **5. RF-10:** sin filtros ni archivar en el MVP. **RF-13:** la captura anónima entra en el MVP (texto corto, email opcional para reclamarla). **RF-20:** «Libros cerca» entra en el MVP en versión sencilla. **RF-21 y RF-22:** zonas ZBZ y notificaciones internas, fuera del MVP. Notas del 2026-11-28.
- **10. Modelo de datos / glosario:** formato del ZBID (8 caracteres en Base32 de Crockford, `XXXX-XXXX`). ADR-0015.
- **5. RF-06 a RF-10 (libros):** obra y ejemplar; con ISBN, los datos de la obra vienen de zBooks o de Open Library y no se corrigen desde un ejemplar (el ISBN manda). La nota del ejemplar es pública (hasta 280 caracteres). ADR-0017 · #108 · #110 · #111.
- **5. RF-09 (etiqueta):** página para imprimir en A4 (el PDF lo hace el navegador), con QR hacia la URL corta `/c/{ZBID}`. ADR-0016 · #32.
- **5. RF-10:** la ficha del ejemplar es pública y nunca dice quién lo registró ni quién lo tiene; buscador y ficha con límite de intentos. ADR-0010 · #109.
- **11. Stack:** Open Library desde el servidor (caché, User-Agent) y `bacon/bacon-qr-code` para el QR. #111 · #32.
- **5. RF-11 a RF-14 (ciclo):** liberar en un punto del mapa con nombre del sitio y pista opcional, con aviso de solo sitios públicos; capturar con o sin cuenta, con comentario corto y, a elegir, la ciudad (autocompletada) o un punto; el email del invitado no se guarda (solo un token para reclamar). #129 · #130 · #131 · #132 · [Refinamiento de la v0.4.0](../notas/2026-11-28-refinamiento-v0.4.0.md).
- **15. Planificación:** el aviso por email al capturar pasa de la v0.5.0 a la v0.4.0 (#133); los comentarios libres en el diario, fuera del MVP (#134); la #33 deja la API y el panel de administración para sus hitos.
- **10. Modelo de datos:** sin tabla `releases`; el diario guarda el sitio de cada entrada (`place_name`, `location`, `location_kind`). ADR-0018 · #129.
