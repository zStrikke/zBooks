---
tipo: diario
fecha: 2026-12-04
sesion: 122
iteracion: "6 (v0.7.0)"
---

# #122 — Cierre de la v0.7.0 y retro de la iteración 6 (#301)

**Iteración:** 6 (v0.7.0)  ·  **Cierre**

## Hecho
- **#290 fusionada** (#272, la demo con puntos, niveles e insignias).
- **#286 cerrada sin hacer:** se programó `/user/{username}` con un 301 desde `/u/`, pero al verlo junto el PO prefiere la coherencia con `/b/` y `/c/`. Ninguna ruta cambia.
- **Para qué sirve `/c/`:** es la URL impresa en el QR y no puede cambiar nunca; la ficha (`/b/`) sí. Quien entra por ella casi seguro tiene el libro en la mano → #300 (la ficha le invita a capturarlo, backlog).
- **La v0.7.0 funciona entera:** puntos en un libro de cuentas inmutable, seis niveles, once insignias, perfil con la ficha de socio apaisada que gira, «Lo que han provocado tus libros», «Me ha servido» y 👍, el tope de 3 libros al día, eventos de dominio con listeners en cola y una demo que vive su historia.
- CHANGELOG `[0.7.0] - 2026-12-04`, versión `0.7.0`, README, lecciones nuevas en Aprendizajes y, en `CONTRIBUTING.md` §5, los comentarios etiquetados en las líneas clave de cada PR.
- **Consolidación v0.7.x planificada** (hito nuevo): #281 (género en el registro, obligatorio), #291 (editar un libro: los datos solo quien lo registró, sin ISBN y en 5 minutos; «Reportar un error» después), #292 (el interruptor de Mi zona sin texto), #293 (descargar la ficha de socio en A4 a doble cara, maqueta aprobada), #294 (sello «Registrado por ti» en Mis libros), #295 (punto del mapa ↔ fila en «Libros cerca») y #297 (quitar las versiones caducadas).
- **Backlog:** la campana de verdad (#298). La portada (#296) va a la v0.8.0, que pasa a llamarse «Blog y páginas públicas», con la épica #299. El panel (#273) espera a un refinamiento propio.

## Retro de la iteración 6
Borrador de Claude a partir del diario, repasado con el PO.

1. **¿Funcionaron las acciones de la retro anterior?**
   - **La #259 primero:** sí. Fue la primera PR y de ella salió además la #276 (`<x-notice>`), fuera del plan.
   - **Pregunta 11 con las piezas del sistema:** sí para lo planificado. El refinamiento comprobó que la cola y su worker existían y que Reverb no (el aviso sale al recargar). No previó que la transacción de la demo retrasara los eventos (#272).
2. **¿Qué decisiones cambiamos después?**
   - **#286:** decidida, programada y descartada. Dejaba unas rutas largas y otras cortas, y eso solo se vio con el resultado delante.
   - **#291:** editar un libro pasa a ser solo de quien lo registró, sin ISBN y en 5 minutos; sustituirá al ADR-0017.
   - **#285:** la vista previa de Mi cuenta con la ficha apaisada entró a mitad.
3. **¿Qué fallos llegaron al PO?**
   - El género en el registro (#281) se daba por incluido y estaba aparcado en otro hito.
   - El panel de avisos anunciaba versiones ya pasadas (#297).
   - «Mi zona activa» (#292) y la ficha sin botón de descarga (#293).
   - Detalles de UX que salieron al recorrer la web con la iteración terminada → el hito de consolidación v0.7.x.
4. **¿El ritmo es sostenible?** 13 PRs en unas 14 horas (del 3 de diciembre a las 23:07 al 4 a las 12:59), con fusiones hasta las 3:30. **El PO fusionaba confiando en las pruebas en local**, sin revisar los diffs. El resumen previo y el orden de revisión le sirven; falta que revisar cueste poco.
5. **¿Estamos más cerca de la frase?** Sí: ahora hay motivos para liberar y capturar, y el impacto se ve. «Lo que han provocado tus libros» responde al perfil detractor y las insignias, al adolescente. Faltan del QR a capturar (#254, #300) y producción.
6. **¿Qué sobra o falta?**
   - **Funciona:** los eventos de dominio (puntos, niveles, insignias y la demo, de los mismos listeners y sin tocar las Actions) y `/code-review`, que en la #286 cazó el 405 y el query perdido.
   - **Falta:** recorrer la web entera antes de cerrar, no solo cada historia.

## Decisiones (acciones para la v0.8.0)
- **PO y Claude:** después de cada release, un hito de consolidación `v0.X.x` para pulir la UX antes de la siguiente iteración. Se estrena con la v0.7.x.
- **Claude:** antes de cada cierre, un recorrido por la web completa con la demo (textos, huecos, versiones caducadas); lo que salga, a la consolidación.
- **Claude:** al abrir cada PR, comentarios en las líneas clave del diff con su etiqueta (🔴 Must see, 🟠 Should see, 🔵 Why this way, 🟢 Good for learning) y capturas si cambia una pantalla (`CONTRIBUTING.md` §5). Se quedan en GitHub para consultarlos más adelante.

## Siguiente paso
Etiqueta `v0.7.0` y release (PO) → cerrar la épica #24 y el hito → consolidación v0.7.x, empezando por las maquetas de #294 y #295.

---

← [#121 — La demo con puntos, niveles e insignias (#272)](2026-12-04-121-la-demo-con-puntos-niveles-e-insignias-272.md) · [#123 — Sin versiones caducadas en la cabecera y la campana (#297)](2026-12-04-123-sin-versiones-caducadas-en-la-cabecera-y-la-campan.md) →
