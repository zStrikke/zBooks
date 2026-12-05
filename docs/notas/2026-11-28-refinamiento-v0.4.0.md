---
tipo: nota
fecha: 2026-11-28
---

# Refinamiento de la v0.4.0: liberar y capturar

Refinamiento del 2026-11-28 (#135), con las [preguntas para empezar un refinamiento](../guias/APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento). Épica #21. Alcance general: [Alcance del MVP](2026-11-28-alcance-mvp.md).

## Las preguntas

**1. Tramo de la frase y demo.** *…lo libero en un sitio, alguien lo captura con el código…*
> Demo: libero un libro en un punto del mapa; otra persona, con o sin cuenta, escanea el QR y lo captura; su entrada sale en el diario y recibo un email.

**2. ¿Qué es básico y lo damos por hecho?**
- Que quien libera se entere de que lo han capturado. Sin aviso, el ciclo no se cierra para él: el email se adelanta de la v0.5.0 (#133).
- Que el libro liberado aparezca en Mis libros («De viaje») aunque ya no lo tenga.

**3. Qué entra y qué no.**

| Dentro | Fuera |
|---|---|
| Liberar en un punto del mapa (#129) | Liberación controlada y en zonas ZBZ |
| Capturar con cuenta (#130) y sin cuenta (#131) | Marcar como perdido |
| Reclamar una captura sin cuenta (#132, should) | Ocultar o denunciar entradas, moderación (v0.6.0) |
| Aviso por email al capturar (#133) | Comentarios libres en el diario (#134) |
| Privacidad del ciclo (#33) | API (v0.11.0) |

**4. De quién es cada dato.**

| Dato | De quién | Al crearlo | Cambiarlo / borrarlo |
|---|---|---|---|
| Liberación (punto, nombre del sitio, pista) | Del ejemplar; la hace su poseedor | Entrada «liberado» en el diario; el libro se queda sin poseedor | No se edita en la v0.4.0 |
| Captura (comentario, dónde) | De quien captura; el invitado, sin cuenta | Entrada «capturado» (y «liberado» si ya lo ha dejado); el libro pasa a su estantería, a `caught` si es invitado, o a `released` | No se edita en la v0.4.0 |
| Email del invitado | Del invitado | Se envía el enlace para reclamar y **no se guarda**: solo queda un token cifrado | El enlace caduca a los 30 días |

La obra no cambia en todo el ciclo: liberar y capturar son del ejemplar.

**5. Público y privado.**
- El diario es público, pero nunca dice quién: «un usuario» o «un invitado» (#33, ADR-0010).
- Fechas públicas por franjas («hace un rato», «esta semana»…); a partir de 30 días, solo la fecha.
- El punto exacto de una liberación es público: por eso se avisa de que sea un sitio público. El de una captura, solo si quien captura elige un punto; si no, la ciudad.
- El email del aviso dice dónde lo encontraron, nunca quién.

**6. Decisiones del PO.**
1. **Aviso por email en la v0.4.0.**
2. **Dónde se encontró, a elegir:**
   - la ciudad o el pueblo, con autocompletado (Nominatim, como Mi zona) para que la misma ciudad se escriba igual;
   - un punto concreto en el mapa, con un aviso antes: es para bibliotecas, parques…, nunca domicilios.
3. **El email del invitado no se guarda.**
4. **Comentarios libres en el diario, fuera del MVP** (#134).
5. **El estado dice quién tiene el libro; el diario guarda qué pasó y dónde.** Al revisar esta PR, el PO vio que mezclábamos estados en el tiempo con estados geográficos.
   - El histórico es `journal_entries`, con las entradas repetidas que haga falta (capturado, capturado…). Las veces que se ha capturado son sus entradas «capturado».
   - Se puede capturar en **cualquier estado menos un libro que tengo yo**: el libro se mueve aunque nadie lo marque. Si lo tenía otro usuario, para él se da por liberado.
   - **Dónde estuvo:** al liberar, un punto obligatorio; al capturar, opcional (ciudad o punto).
   - Al capturar, **«¿Qué haces con él?»**: *me lo quedo* o *ya lo he dejado en otro sitio* (se guarda también «liberado», con su punto). Así un invitado también puede liberar.
   - Si nadie cuenta nada, no se inventan entradas: el mapa del viaje une los sitios conocidos por orden.
   - [Diagrama 03](../diagramas/03-estados-ejemplar.md) rehecho.
6. **Al validar las maquetas:**
   - «No decirlo» como tercera opción de dónde se encontró;
   - cada ubicación lleva un asterisco: es la última registrada, alguien puede haberlo movido;
   - si solo se sabe la ciudad, la ficha dibuja un círculo sobre ella, sin chincheta;
   - el estado `caught` se lee en público «En manos de un lector»;
   - el email del aviso lleva «Dejar de recibir estos avisos» (#133).

**7. ADRs e issues afectados.**
- ADR-0010 (privacidad) y #33: se aplican ahora; la API y el panel de administración salen de la #33.
- ADR-0013 y ADR-0014: Nominatim desde el servidor, reutilizado para la ciudad.
- ADR-0017: no cambia; el ciclo no toca la obra.
- Diagramas 03 (estados), 04 (captura) y 06 (modelo de datos) se actualizan en sus historias.

**8. Pantallas y servicios externos.** Todas en móvil y escritorio, antes de programar:
- liberar un libro (mapa, nombre del sitio, pista, aviso);
- capturar con cuenta y sin cuenta (comentario, ciudad o punto);
- libro capturado (confirmación y qué hacer ahora);
- reclamar una captura;
- ficha de un libro liberado (con el punto en el mapa y el diario);
- Mis libros con el grupo «De viaje»;
- el email del aviso.

Servicios: OpenStreetMap y Leaflet (mapa), Nominatim (ciudad), correo en cola (aviso y enlace para reclamar).

**9. ¿Cabe con un ritmo que deje revisar?** En dos tandas, esperando revisión entre ellas:
1. #129 liberar → #33 privacidad → #130 capturar con cuenta;
2. #131 capturar sin cuenta → #133 aviso → #132 reclamar (should: si no cabe, pasa a la v0.5.0).

## Dónde mirar con calma

- **Privacidad:** que ni el diario, ni el email, ni la ficha digan quién tiene el libro.
- **El invitado:** que su email no se guarde y que el antispam no deje capturar por fuerza bruta.
- **Capturar en cualquier estado:** que capturar un libro que tiene otro usuario no rompa nada (su «De viaje», el aviso) y que nadie capture uno suyo (diagrama 03).
