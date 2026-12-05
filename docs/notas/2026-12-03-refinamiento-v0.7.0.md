---
tipo: nota
fecha: 2026-12-03
---

# Refinamiento de la v0.7.0: gamificación

Refinamiento del 2026-12-03 (#263), con las [preguntas para empezar un refinamiento](../guias/APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento). Épica #24. Contexto: [perspectivas de usuario](2026-12-03-perspectivas-usuarios.md).

**Principio de la iteración:** la gamificación es la sal de zBooks, lo que la hace sentir viva. Enseña **repercusiones en otras personas**, con el libro en el centro; los puntos y el nivel acompañan.

## Las preguntas

**1. Tramo y demo.** La gamificación no añade pasos a la frase del MVP: da motivos para repetirla.
> Demo: libero un libro, alguien lo captura y en mi perfil veo lo que ha provocado: un lector más al que ha llegado, los km que ha viajado y la insignia *Primer vuelo*. Los puntos y el nivel acompañan.

**2. ¿Qué es básico y lo damos por hecho?**
- Los **eventos de dominio no existen**: las Actions no lanzan ninguno. Son la base (#266).
- La **cola existe** (Redis y el contenedor `queue`), hasta ahora solo para emails.
- Las **repercusiones salen de lo que ya hay** (diario y `TraceJourney`), sin guardar nada nuevo.
- **No se recalcula nada de lo anterior:** el entorno es de pruebas y cada versión casi parte de cero. Solo se adapta la demo (#272).

**3. Qué entra y qué no.**

| Dentro | Fuera |
|---|---|
| #259 avisos en crudo (la primera) | Rankings (RF-30) → #273 |
| Tope de 3 libros al día (#265) | Configuración en el panel (RF-31) → #273 |
| Eventos de dominio y cola (#266, ADR-0023) | Del QR a capturar (#254) → futura iteración de mejoras |
| Puntos con libro de cuentas (#267) | Trotamundos por países (pide geocodificación inversa) → #273 |
| Niveles (#268) e insignias con aviso (#269) | Aviso en directo con Reverb → v0.8.0 (#25) |
| Repercusiones (#270) y perfil apaisado (#82) | Puntos por eventos (llegan en la v0.9.0) |
| «Me ha servido» y 👍 (#271) | |
| La demo (#272), la última | |

**4. De quién es cada dato.**

| Dato | Crear | Cambiar | Borrar | Quién lo ve |
|---|---|---|---|---|
| Transacción de puntos | El listener, al recibir un evento | Nunca (correcciones con negativos) | Con la cuenta (#218) | Solo el dueño |
| Insignia | El listener | No | Nunca se pierde; con la cuenta | El dueño (y sus amigos, #37) |
| Like | Miembro verificado, uno por contenido | Se puede quitar | Con la cuenta | Todos ven el número, nadie quién |
| Aviso (`notifications`) | El listener | Se marca como visto | Al verlo | El dueño |

- **Reseña borrada u ocultada:** −2. **Libro retirado o perdido:** no se resta nada.
- **Captura de un invitado:** ni puntos ni lector hasta que la reclama al crear su cuenta; entonces, +2 para él y +5 para quien registró el libro.
- **Tope de 3 libros al día:** por día natural, hora de Madrid.

**5. Público y privado.**
- El perfil sigue cerrado (#93): solo tú. Con amigos (#37) verán nivel, insignias y repercusiones, **nunca los puntos**.
- La ficha del libro enseña su repercusión («Ha llegado a 3 lectores · 412 km»), que ya se deducía del diario, y nada de quién lo registró.
- Las insignias no dicen qué libro ni qué día exacto, solo el mes: *Rescatador* el mismo día que una captura delataría quién fue (ADR-0010).

**6. Decisiones del PO.**
1. **Puntos:** registrar +1, liberar +3 (una vez por ejemplar y persona), capturar +2 (una vez por ejemplar), alguien captura un libro tuyo +5, reseñar +2. **Sin límites diarios.**
2. **Nadie registra más de 3 libros al día**, para todo el mundo. Sustituye a los límites diarios de puntos.
3. **Niveles:** Lector (0), Lector habitual (15), Liberador (50), Cazador de libros (120), Bibliotecario (250), Bibliotecario global (500). **Un nivel conseguido no se pierde**, como las insignias, aunque luego bajen los puntos.
4. **Insignias:** Primer vuelo, Primera captura, Cazador (10 capturas), Trotamundos (un libro tuyo pasa de 1.000 km), Maratón (5.000 km sumando tus libros), Crítico (10 reseñas), Relevo (capturar y volver a liberar en menos de 30 días), Rescatador (capturar un libro perdido), Padrino (un libro tuyo llega a 5 lectores), Vecino (6 libros liberados en tu zona), Cronista (10 comentarios en diarios). Solo se enseñan las conseguidas, al estilo de GitHub.
5. **Lector:** cada persona distinta con cuenta que ha capturado el libro; no cuenta quien lo registró.
6. **Aviso de insignia y de nivel en la web** al recargar (tabla `notifications`), sin email. `wire:poll` descartado; Reverb en la v0.8.0.
7. **Likes hechos a mano**, sin paquete: solo verificados, solo el número, sin puntos.
8. **Perfil:** opción C del lienzo con cambios (#82): bio en el anverso, reverso con «zBooks», giro con botón, y debajo «Lo que han provocado tus libros», «Tu nivel» y la vitrina de insignias.

**7. ADRs e issues afectados.**
- **ADR-0004** revisado (sin límites diarios, una vez por ejemplar, correcciones) y **ADR-0010** revisado (insignias y repercusión). **ADR-0023** nuevo: eventos de dominio y listeners en cola. Diagrama 05 al día.
- #24 reescrita · #82 decidida · comentarios en #254, #218, #37 y #25 · nueva #273 (ideas del panel).

**8. Pantallas y servicios externos.** Perfil decidido en el lienzo (fila «v0.7.0 · Perfil con gamificación»). Faltan las maquetas de la ficha del libro, el aviso, el tope al registrar y los likes (#264). Servicios: ninguno nuevo.

**9. ¿Cabe con buen ritmo?** Unas 10 PRs, la mitad que la v0.6.0. Orden: #259 → #265 → #266 → #267 → #268 → #269 → #270 → #82 → #271 → #272. Si no llega, caen por el final.

**10. Qué pasa en el mundo real sin que la web se entere.** Un libro que pasa de mano en mano sin capturas llega a más gente de la que contamos: se acepta, sin nota. Las paradas de solo la ciudad suman km hasta su centro. Las cuentas falsas necesitan email verificado; detectarlas, en #273.

**11. De dónde sale cada dato.** Lectores, Relevo, Rescatador y Cronista: el diario. Km: `TraceJourney`. En circulación: `BookStatus`. Vecino: `user_zones`. Nuevo: eventos, `point_transactions`, `user_badges`, `notifications` y `likes`. La demo crea el diario sin pasar por las Actions: tendrá que lanzar los eventos (#272).
