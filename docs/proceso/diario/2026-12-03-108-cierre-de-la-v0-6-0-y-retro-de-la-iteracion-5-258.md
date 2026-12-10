---
tipo: diario
fecha: 2026-12-03
sesion: 108
iteracion: "5 (v0.6.0)"
---

# #108 — Cierre de la v0.6.0 y retro de la iteración 5 (#258)

**Iteración:** 5 (v0.6.0)  ·  **Cierre**

## Hecho
- **#257 fusionada** (nota de perspectivas, #253). El hito v0.6.0 se queda solo con la épica #23.
- **La v0.6.0 funciona entera:** panel Filament con usuarios, libros, roles y configuración; reseñas por ejemplar con foto y la media de la obra; reportes con ocultado automático y moderación en el panel; ficha pública sin ZBID; retirar un libro y perdido a los 12 meses; fotos en el diario.
- CHANGELOG `[0.6.0] - 2026-12-03`, versión `0.6.0`, README y lecciones nuevas en Aprendizajes (con la pregunta 11 del refinamiento ampliada).
- **Diario:** las entradas de la #224 a la #253 iban numeradas con la issue y ahora son la #102 a la #107, con sus separadores.
- **Issues nuevas:** #259 (el layout enseña en crudo las claves de aviso que no conoce, v0.7.0) y #260 (propuesta: Confluence del proyecto generado desde el repo, Post-MVP).

## Retro de la iteración 5
Borrador de Claude a partir del diario, repasado pregunta a pregunta con el PO.

1. **¿Funcionaron las acciones de la retro anterior?**
   - **La #195 primero:** sí. Se cerró en tres PRs y las Actions nuevas (`ReviewBook`, `ReportContent`, `RetireBook`, `CorrectReview`…) salieron sin discutir dónde iban.
   - **Pregunta 11 en el refinamiento:** a medias. Sirvió para los datos, pero la nota daba por hecho que existía el contenedor `scheduler` y no estaba (#225). La #253, en cambio, lo comprobó todo en el código antes de escribirse.
   - **Renombrados con prueba:** no hizo falta.
2. **¿Qué decisiones cambiamos después?**
   - **Retirar no es por deterioro (#224):** nadie avisa de que un libro se ha estropeado, así que retirar es sacar uno tuyo de circulación porque quieres. Lo habría destapado la pregunta 10 aplicada a la historia.
   - **Perdido también en manos de un invitado (#225):** habría salido repasando todos los estados del diagrama 03, no solo «liberado».
   - **La demo con `migrate:fresh` (#245):** preguntar para qué se usa quitó el problema entero.
   - **Fotos en el diario (#217) y cambiar la foto de la reseña (#249)** pasaron de Post-MVP a la iteración, con su refinamiento corto y sus maquetas.
   - **Menores:** borrar la reseña con confirmación en línea, reportar también desde la ficha pública, `note_author_id` y Filament 5 en lugar de la 3.
3. **¿Qué fallos llegaron al PO?**
   - Claves de aviso en crudo en la cabecera, dos veces (#221, #224): el layout pinta las que no están en su lista → #259.
   - El `scheduler` no existía aunque la nota lo daba por hecho (#225).
   - Trabajo de reseñas sin commit en un stash de `tmp/demo-ngrok` (#095).
   - Nombres de tests en español en cuatro ficheros (#098, ADR-0011).
   - La numeración del diario, rota después de la #101.
   - `/code-review` cazó antes de llegar al PO el contador de `throttle` compartido (#230), carreras en el límite de invitados (#205), fotos ilegibles con 500 (#226) y la caché de la foto antigua (#249): no hubo PR en la que no encontrara algo real.
4. **¿El ritmo es sostenible?** 17 PRs desde el refinamiento (27 en toda la iteración, del 30 de noviembre al 3 de diciembre), varias fusionadas de madrugada, y casi la mitad fuera del plan inicial. Las PRs son pequeñas, se prueban en el PC del PO antes de subirlas y **el PO ha revisado los diffs**. El ritmo se mantiene.
5. **¿Estamos más cerca de la frase?** Sí, aunque de forma indirecta. La moderación es requisito para abrirlo a gente real, y retirar y perdido dan al ciclo un final honesto. Faltan producción (v1.0.0) y quitar fricción en la captura. Por perfil ([nota de perspectivas](../notas/2026-12-03-perspectivas-usuarios.md)):

   | Perfil | Lo que le falta para usarlo de verdad |
   |---|---|
   | Jubilado/a poco digital | Del QR a capturar en un toque (#254), botones y textos grandes |
   | Adolescente | Retos e insignias (v0.7.0), compartir el viaje (#256) |
   | Entusiasta lector/a | Lista de deseos, búsqueda por título, estadísticas personales |
   | Curioso/a que se lo encuentra | «¿Y ahora qué?» tras capturar, «Libros cerca» sin cuenta (#255) |
   | Escéptico/a de la privacidad | Aviso de la foto en todas las subidas, página de privacidad en lenguaje llano |
   | Detractor/a | Puntos oficiales cubiertos (ZBZ), impacto visible |
   | Discapacidad visual | El viaje como lista de texto, descripción de las fotos |
   | Familia o docente | Grupos o colecciones con su mapa, modo escolar |
   | Moderador · fundador · comercial | Moderación de fotos, empezar por un barrio, puntos patrocinados |

6. **¿Qué sobra o falta?**
   - **Funciona:** `/code-review medium`, programar en la terminal del PO con Docker, `make status`, Xdebug, los tests de navegador y el refinamiento corto en la issue (#217).
   - **Falta:** los tests en paralelo en local, shellcheck, afinar la CI (#179, #215) y comprobar en el código las piezas que da por hechas el refinamiento.

## Decisiones (acciones para la v0.7.0)
- **Corregido:** `master` ya estaba protegida con un ruleset (borrado, force-push, PR y CI obligatorias). La comprobación de `CLAUDE.md` solo ve la protección clásica y por eso respondía 404; se cambia en la #262.
- **Claude:** la pregunta 11 del refinamiento cubre datos y piezas del sistema, comprobados en el código (ya en Aprendizajes).
- **Claude:** la #259 como primera tarea de la v0.7.0.

## Siguiente paso
Etiqueta `v0.6.0` y release (PO) → cerrar la épica #23 y el hito y pasar a `0.7.0-dev` → refinamiento de la v0.7.0 (gamificación, épica #24) con las preguntas, el análisis funcional y la nota de perspectivas.

---

← [#107 — Nota: perspectivas de usuario y de negocio (#253)](2026-12-03-107-nota-perspectivas-de-usuario-y-de-negocio-253.md) · [#109 — Refinamiento de la v0.7.0: gamificación (#263)](2026-12-03-109-refinamiento-de-la-v0-7-0-gamificacion-263.md) →
