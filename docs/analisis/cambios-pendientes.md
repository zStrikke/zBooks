# Cambios pendientes para la próxima versión del análisis

Lista de lo que cambia respecto al [análisis funcional vigente](analisis-funcional.md) (v1.6). Se va llenando durante las iteraciones y se vacía al publicar la siguiente versión: entonces pasa a la página «Cambios en la versión X» del documento.

Cada línea indica la sección afectada y la decisión que lo justifica (ADR, issue o diario).

## Pendientes

- **CU-04 y RF-15 (recorrido):** el viaje va en una pestaña «Viaje» de la ficha, pública; una captura sin decir dónde es una parada sin sitio que no suma km; las paradas de solo la ciudad suman km aproximados (≈). Sin «Reproducir viaje» en el MVP. ADR-0018 (revisión 2026-11-29), #175.
- **RF-20 (Libros cerca):** con Mi zona encendida, los libros **liberados** cuya última ubicación es un punto dentro del radio, del más cerca al más lejos y con distancia aproximada; sin zona o apagada, invita a activarla. La lista «sin especificar por tu zona» sale del MVP: ningún libro liberado tiene solo la ciudad (#173, Post-MVP). #172.
- **Arquitectura (sección técnica):** validación de formularios en Form Requests y reglas de dominio en las Actions (ADR-0019). Las capas (controladores finos, Actions cuando la lógica tiene peso o la usará la API, `app/Books` como vocabulario del dominio, sin `Services`) son una directriz de `CLAUDE.md`, no una norma: ADR-0020 retirado (#195, #199). El ZBID se resuelve con un route binding.
- **Calidad y entorno:** tests de navegador con Pest Browser y Playwright para los mapas (grupo `navegador`, `make navegador`, job propio en la CI). #167, #202.
- **Datos de demostración:** `zbooks:demo` (`make demo`), Barcelona con personas ficticias; nunca en producción. #34, #191.
