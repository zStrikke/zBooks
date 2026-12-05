---
tipo: nota
fecha: 2026-11-30
---

# Refinamiento de la v0.6.0: panel, reportes y reseñas

Refinamiento del 2026-11-30 (#219), con las [preguntas para empezar un refinamiento](../guias/APRENDIZAJES.md#preguntas-para-empezar-un-refinamiento). Épica #23. Alcance general: [Alcance del MVP](2026-11-28-alcance-mvp.md).

## Las preguntas

**1. Tramo y demo.** Primera versión después del MVP: que la plataforma se pueda moderar y que los libros tengan opiniones.
> Demo: un moderador resuelve un reporte desde el panel, y un miembro reseña un libro y ve la valoración media de la obra.

**2. ¿Qué es básico y lo damos por hecho?**
- La valoración media es de la **obra**: suma las reseñas de todos sus ejemplares.
- Los roles ya existen (migración); el panel solo los asigna.
- Un reporte nunca borra nada: **ocultar antes que borrar**, y todo se puede restaurar.

**3. Qué entra y qué no.**

| Dentro | Fuera |
|---|---|
| Panel Filament: usuarios, libros (solo lectura), roles y configuración (#220) | Zonas ZBZ, canales y eventos en el panel (llegan con sus versiones) |
| Reseñas por ejemplar (#221) y media de la obra (#222) | Respuestas o «me gusta» en reseñas |
| Reportes y ocultado automático (#223) | Suspender cuentas, reputación mínima |
| Retirar un libro (#224) y perdido a los 12 meses (#225) | Imágenes en el diario (#217) |
| Imagen en la reseña (#226), la última | Borrar la cuenta (#218) |

**4. De quién es cada dato.**

| Dato | Crear | Cambiar | Borrar | Quién lo ve |
|---|---|---|---|---|
| Reseña (1–5, texto, imagen) | Miembro verificado con el ejemplar en su estantería; una por persona y ejemplar | El autor, solo 5 minutos | El autor, cuando quiera: «Reseña borrada por el usuario» (o «por un moderador»); soft delete | Todos, firmada «un lector»; el autor ve «tú» |
| Reporte | Miembro verificado; uno por persona y contenido; nunca de lo propio | No; se puede retirar | Se conserva aunque se borre el contenido | Solo moderadores |
| Ocultado | Al llegar al umbral o por un moderador | El moderador lo restaura | No | Todos ven el aviso; el autor miembro recibe un aviso |
| Retirado | Quien registró el libro, con el libro en su estantería | Vuelve a circular si lo libera desde «Retirados» o si alguien lo captura | No | Marca final en el diario |
| Perdido | La tarea de los 12 meses | Se reactiva si alguien lo captura | No | Marca final en el diario |
| Umbral de reportes | Admin, en el panel (por defecto 3) | Admin | No | Admin |

**5. Público y privado.**
- Las reseñas cuelgan del **ejemplar** y van firmadas **«un lector»**: decir quién la escribió diría quién tuvo el libro (ADR-0010). Con amigos (RF-52) se verá el nombre.
- La zona de un usuario en el panel solo la ve el admin, no el moderador.
- Quién reporta solo lo ven los moderadores.

**6. Decisiones del PO.**
1. **Reseñar solo mientras el ejemplar está en tu estantería.** Es una opinión del ejemplar que has encontrado, no de la obra: para reseñar lecturas, Goodreads. Quien captura y lo deja en el mismo paso no puede reseñarlo. Una por ejemplar; no preocupa que infle la media.
2. **Reportar** («reportar», no «denunciar»): solo miembros verificados. Al llegar al umbral, se oculta solo («Oculto por acumulación de reportes»), en notas, comentarios del diario y reseñas. Lo restaurado por un moderador ya no se oculta solo. ADR-0021.
3. **Sin cuenta, solo un comentario de texto en el diario:** ni reseñas, ni reportes, ni imágenes.
4. **Imagen en la reseña:** una, opcional, con aviso de no enseñar caras; queda ligada a la cuenta. Última historia: si no llega, se aplaza. *Añadido el 2026-12-02:* también **fotos en el diario** (#217, antes Post-MVP), al liberar y al capturar, solo miembros verificados; la de una liberación sale en «Dónde está», y sin el punto exacto se avisa de que la foto puede enseñar el sitio. Las miniaturas se abren ampliadas.
5. **Perdido** es automático: libro liberado sin entradas en el diario en 12 meses. *Actualizado al programar la #225:* también uno en manos de un invitado (`caught`, sin poseedor), porque nadie puede liberarlo desde la web; en la estantería de un usuario, nunca. **Retirado** solo lo marca quien lo registró, y solo si lo tiene en su estantería: no puede archivar un libro que tiene otra persona y le toca ir a buscarlo. *Actualizado al programar la #224:* no hace falta que esté estropeado; lo saca de circulación cuando quiera, porque si un libro se estropea o se pierde nadie lo va a decir.
6. **Capturar siempre funciona**, también un libro perdido o retirado: vuelve a `caught` y el viaje sigue tras la marca. Registrar el mismo libro físico otra vez es un ejemplar nuevo.
7. **Retirar se deshace** liberándolo desde «Retirados» en Mis libros, o con una captura.
8. **Roles del panel:** moderador y admin ven reportes, usuarios y libros; solo el admin asigna roles, toca la configuración y ve las zonas. Nadie suspende cuentas en esta versión.
9. **Borrar la cuenta** será soft delete con limpieza programada tras un plazo (#218, Post-MVP).

**7. ADRs e issues afectados.**
- **ADR-0021** nuevo: reportes y ocultado automático.
- ADR-0010: se aplica a las reseñas sin cambios. ADR-0002: Filament (aún no está instalado). ADR-0015 y ADR-0017: un nuevo registro es un ejemplar nuevo.
- `Lost` y `Archived` ya existen en `BookStatus`, sin uso.
- Nuevas en Post-MVP: #217 (imágenes en el diario) y #218 (borrar la cuenta).
- Diagramas 02 (ER: reseñas, reportes, configuración) y 03 (estados `lost` y `archived`): se actualizan con sus historias.

**8. Pantallas y servicios externos.** Maquetas en [`docs/diseno/v0.6.0`](../diseno/README.md) (#227), aprobadas el 2026-11-30: ficha con media y reseñas, reseñar con foto, reportar (con motivo) y ocultado, retirar y marcas del diario. Al validarlas: retirar se deshace liberándolo desde «Retirados» en Mis libros, y no se ocultan libros desde el panel (solo lectura). El panel no lleva maquetas (aspecto de Filament). Servicios: ninguno nuevo. *Al programar la #225:* el scheduler no existía en Docker; se añade el servicio `scheduler`.

**9. ¿Cabe con buen ritmo?** Siete historias, dos más que la v0.5.0. Orden: panel → reseñas → media → reportes → retirar → perdido → imagen. Si no llega, caen por el final: la imagen y luego el perdido automático.

**10. Qué pasa en el mundo real sin que la web se entere.** Un libro perdido o retirado puede aparecer: la captura lo reactiva. Un libro se deteriora sin que nadie lo diga: por eso el perdido es automático.

**11. De dónde sale cada dato.**
- Reseñas e imagen: el formulario nuevo de la ficha.
- Media: las reseñas visibles de los ejemplares de la obra (no hay página de obra: va en la ficha del ejemplar).
- Umbral: configuración del panel. Retirado: el botón nuevo. Perdido: la fecha de la última entrada del diario.
