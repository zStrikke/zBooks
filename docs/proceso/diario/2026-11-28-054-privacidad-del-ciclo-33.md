---
tipo: diario
fecha: 2026-11-28
sesion: 54
iteracion: "3 (v0.4.0)"
---

# #054 — Privacidad del ciclo (#33)

**Iteración:** 3 (v0.4.0)  ·  **Primera tanda (2 de 3)**

## Hecho
- **Franjas:** `App\Privacy\PublicMoment` enseña la fecha y la franja (madrugada, mañana, tarde, noche) en hora de España; pasados 30 días, solo la fecha. Lo usan el diario y «Dónde está».
- **Autor:** `JournalEntryPolicy::viewAuthor`. Hoy solo el autor se ve a sí mismo; los amigos (#37) entrarán ahí.
- **Test de barrido:** recorre la ficha (sin sesión, otro usuario, quien escribió) y Mis libros, y falla si aparece una hora exacta o un nombre o email ajeno.
- Revisión del ADR-0010 con cómo se ha implementado.
- 365 tests; 95 críticos.

## Diferencia con las maquetas
- Las maquetas decían «esta semana», «ayer» o «ahora». El ADR-0010 dice fecha y franja, y es lo que se ha hecho: «hace un rato» daría la hora casi exacta.

## Siguiente paso
#130 capturar con cuenta: cierra la primera tanda.

---

← [#053 — Liberar un libro (#129)](2026-11-28-053-liberar-un-libro-129.md) · [#055 — Capturar un libro con cuenta (#130)](2026-11-28-055-capturar-un-libro-con-cuenta-130.md) →
