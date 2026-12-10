---
tipo: diario
fecha: 2026-11-28
sesion: 57
iteracion: "3 (v0.4.0)"
---

# #057 — Aviso por email al capturar (#133)

**Iteración:** 3 (v0.4.0)  ·  **Segunda tanda (2 de 3)**

## Hecho
- **`BookCaught`**, en cola y después del `COMMIT`: a quien lo registró, a quien lo liberó por última vez y a quien lo tenía (`CatchRecipients`). Nunca a quien lo captura ni dos veces a la misma persona. También con las capturas sin cuenta.
- **Qué dice:** dónde (la ciudad o el sitio), el comentario y, si lo ha vuelto a dejar, dónde. Nunca quién. En el idioma de cada cuenta (`preferredLocale`).
- **Dejar de recibirlos:** enlace firmado de 90 días que pide confirmar con un botón, para que un programa que abra el enlace no los apague. Se encienden en Mi cuenta (`users.notify_catches`).
- Lo que escribe la gente va al email como texto: su Markdown no se convierte en enlaces.
- 410 tests; 116 críticos.

## Siguiente paso
#132 reclamar una captura (con el email opcional que viene de la #131).

---

← [#056 — Capturar sin cuenta (#131)](2026-11-28-056-capturar-sin-cuenta-131.md) · [#058 — Capturar: un solo «dónde» (#145)](2026-11-28-058-capturar-un-solo-donde-145.md) →
