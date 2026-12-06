---
tipo: adr
numero: 21
estado: aceptado
fecha: 2026-11-30
---

# ADR-0021: Reportes con ocultado automático al llegar a un umbral

- **Estado:** Aceptado (2026-11-30, PO)
- **Fecha:** 2026-11-30
- **Decisores:** PO, Claude

## Contexto

La v0.6.0 trae reseñas y moderación (RF-26). Con un equipo pequeño no habrá un moderador mirando a todas horas: hace falta que la comunidad se controle sola, sin que unos pocos puedan tumbar contenido legítimo.

Se puede reportar una nota de libro, un comentario del diario o una reseña.

## Opciones consideradas

1. **Solo moderación manual:** nada se oculta hasta que un moderador lo mira. Lento.
2. **Ocultado automático al llegar a un umbral,** con restauración manual.
3. **Borrado automático:** irreversible y fácil de abusar.

## Decisión

Elegimos la **opción 2**:

- Reportan solo **miembros verificados**, **una vez por contenido** y nunca lo propio. Un reporte se puede retirar.
- Al llegar al **umbral** (configuración del panel, por defecto 3), el contenido se oculta y se ve «Oculto por acumulación de reportes». Nunca se borra.
- Un moderador puede ocultar a mano y **restaurar**. Lo restaurado ya no se oculta solo, para cortar el bucle.
- El autor, si es miembro, recibe un aviso. Quién reporta solo lo ven los moderadores. Los reportes se conservan aunque se borre el contenido.

## Consecuencias

**Positivas**
- La comunidad reacciona sin esperar a un moderador; todo es reversible.

**Negativas / riesgos**
- Varias cuentas coordinadas pueden ocultar algo legítimo hasta que un moderador lo restaure. Lo frenan la verificación de email y un reporte por persona.

**Seguimiento**
- Si hay abuso, subir el umbral o exigir reputación mínima (gamificación, v0.7.0).

## Referencias

- RF-26 · ADR-0010 · #223 · [refinamiento de la v0.6.0](../proceso/notas/2026-11-30-refinamiento-v0.6.0.md)

## Revisiones

- **2026-12-01 (#223, PO):** reescribir un contenido reportado (la nota la puede reescribir quien tiene el libro) **no cambia su estado de moderación**. Si estaba oculto sigue oculto, y los reportes pendientes siguen contando, para que reescribir no sirva para esquivar el ocultado. Lo arregla un moderador desde el panel (restaurar o descartar).
- **2026-12-06 (#291, H2):** un error en los datos de un libro (título, autor o idioma) se reporta **aparte**, en `details_reports`: no oculta nada, no tiene motivo a elegir y lleva un texto obligatorio. Así no cuenta para el umbral de la nota, y quien reportó la nota también puede reportar los datos. Con o sin ISBN (PO).
