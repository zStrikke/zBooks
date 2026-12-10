---
tipo: diario
fecha: 2026-11-28
sesion: 51
iteracion: "3 (v0.4.0)"
---

# #051 — Refinamiento de la v0.4.0: liberar y capturar (#135)

**Iteración:** 3 (v0.4.0)  ·  **Refinamiento**

Primero con las [preguntas para empezar un refinamiento](../APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento). Respuestas en las [notas del refinamiento](../notas/2026-11-28-refinamiento-v0.4.0.md).

## Hecho
- Historias de la épica #21:
  - #129 liberar;
  - #130 capturar con cuenta;
  - #131 capturar sin cuenta;
  - #132 reclamar una captura (should);
  - #133 aviso por email;
  - y #33 (privacidad) recortada a lo de esta versión.
- Backlog: comentarios libres en el diario (#134).
- Versión `0.4.0-dev` y `cambios-pendientes.md` al día.

## Decisiones del PO
- **El aviso por email entra en la v0.4.0:** quien libera tiene que enterarse de que lo han encontrado, o el ciclo no se cierra para él.
- **Dónde se encontró, a elegir:** la ciudad, con autocompletado para que nadie la escriba distinta, o un punto concreto, con un aviso de que es para bibliotecas, parques…, nunca domicilios.
- **El email del invitado no se guarda:** se le manda el enlace para reclamar y queda solo un token cifrado.
- **Comentarios libres, fuera del MVP.**
- **El estado dice quién tiene el libro; el diario guarda qué pasó y dónde** (al revisar la PR). El PO vio que mezclábamos el tiempo con el sitio. Se puede capturar en cualquier estado menos uno propio; al capturar se elige «me lo quedo» o «ya lo he dejado en otro sitio»; liberar pide un punto obligatorio. El histórico, con capturas repetidas, es el diario. Diagrama 03 rehecho; #130, #131 y #133 al día.

## Lo que salió de las preguntas
- «¿Qué es básico?» sacó dos cosas que no estaban: el aviso al liberador y ver en Mis libros los libros que están de viaje.
- «¿De quién es cada dato?» dejó claro que el ciclo es del ejemplar: la obra no se toca (ADR-0017).
- Lo que no sacaron las preguntas: qué pasa cuando el libro se mueve sin pasar por la web. Lo vio el PO al revisar. Pregunta para la próxima: **¿qué pasa en el mundo real que la web no se entera?**

## Pendiente
- **Análisis funcional v1.6** (#136): en su propia PR, para que esta sea corta de revisar.

## Siguiente paso
Maquetas de la v0.4.0 en móvil y escritorio → primera tanda: #129 → #33 → #130.

---

← [#050 — Cierre de la iteración 2 y v0.3.0 (#127)](2026-11-28-050-cierre-de-la-iteracion-2-y-v0-3-0-127.md) · [#052 — Maquetas de la v0.4.0 (#129–#133)](2026-11-28-052-maquetas-de-la-v0-4-0-129-133.md) →
