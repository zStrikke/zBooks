---
tipo: diario
fecha: 2026-11-28
sesion: 41
iteracion: "1 (v0.2.0)"
---

# #041 — Cierre de la iteración 1 y v0.2.0 (#103)

**Iteración:** 1 (v0.2.0)  ·  **Del 1 al 28 de noviembre** (trabajo efectivo del 1 al 6)

## Objetivo de la sesión
Cerrar la v0.2.0 con su retrospectiva y fijar cómo evitar que el alcance vuelva a crecer sin control.

## Hecho
- **v0.2.0:** registro con verificación de email, login y recuperación de contraseña, roles, textos legales, ficha de socio y perfil (privado), Mi cuenta, Mi zona (primera tabla con PostGIS), web traducible, menú de usuario con campana, y `make check`, `make post-pull` y `make descargar-docs`. 27 issues y 31 PRs (contando esta) y 201 tests.
- CHANGELOG `[0.2.0]`, versión `0.2.0` y README al día.
- **Reglas de alcance** en CONTRIBUTING (§1, «Alcance de una iteración»).
- `cambios-pendientes.md` al día con lo decidido en la iteración.
- Primera aplicación de la regla nueva: la idea de vigilar los avisos de Composer va a una issue del backlog (#104), no a este cierre.

## Retro de la iteración 1
- ✅ Diseñar antes de programar funcionó: la ficha de socio se iteró en el lienzo de diseño, no rehaciendo código.
- ✅ La revisión del PO cambió decisiones de verdad: perfil privado, distancias a la mitad, apagar la zona sin borrarla.
- ✅ `make post-pull` y el test de traducciones evitan errores sin tener que acordarse de nada.
- 🔧 **El alcance creció** con ideas improvisadas: unas 10 issues no planificadas (#78, #80, #86, #89, #91, #93, #95, #97, #99), la #17 volvió de la v0.3.0 y la API se aplazó. Lo pedido era fácil de añadir y se añadía.
- 🔧 **zBooks se estaba construyendo como una red social justificada en los libros**, no al revés: tras dos versiones no existe ni un libro, y sí ficha de socio, campana con eventos y amistad, «Amigos» en el menú y diseños de gamificación. Cinco de los once hitos son capa social.
- 🔧 Decisiones que dieron la vuelta (perfil público → privado, vista previa con pestañas → una sola). Como en la iteración 0: en privacidad y producto, preguntar antes de construir.
- 🔧 Fallos de entorno que se vieron tarde: el enlace `public/storage` (#89) y un `npm run build` que falló sin avisar.
- 🔧 Conflictos en el diario y el CHANGELOG por tener varias PRs abiertas a la vez.
- 🔧 `master` se puso en rojo dos veces por avisos de seguridad nuevos, sin tocar código (#60, #101).

## Decisiones
- **El MVP en una frase:** *registro un libro, obtengo su ZBID, lo libero en un sitio, alguien lo captura con el código y yo veo su viaje.* Lo que no sirva a esa frase queda fuera hasta que funcione de principio a fin.
- **Las ideas nuevas van a una issue, nunca a la iteración en curso.** Solo entran bugs y lo que bloquee el objetivo; ajustar lo que ya está en el alcance sí vale.
- **Reservar basta:** lo caro de cambiar después es el modelo de datos y la privacidad, y eso se deja escrito en un ADR. Las funcionalidades futuras se apuntan en su issue, no se construyen antes.
- **Una sola PR abierta a la vez.**
- **Claude avisa** cuando una petición se sale de la iteración, en vez de hacerla sin más.
- **Análisis v1.6** después del refinamiento de la v0.3.0, que revisará la hoja de ruta con el MVP como marco.

## Siguiente paso
Etiqueta `v0.2.0`, release y `0.3.0-dev` → refinamiento de la v0.3.0 (libros y ZBID): MVP, hoja de ruta y orden.

---

← [#040 — Avisos de seguridad en las dependencias (#101)](2026-11-28-040-avisos-de-seguridad-en-las-dependencias-101.md) · [#042 — Refinamiento de la v0.3.0 con el MVP como marco (#106)](2026-11-28-042-refinamiento-de-la-v0-3-0-con-el-mvp-como-marco-10.md) →
