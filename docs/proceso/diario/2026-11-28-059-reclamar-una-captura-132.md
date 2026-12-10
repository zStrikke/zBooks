---
tipo: diario
fecha: 2026-11-28
sesion: 59
iteracion: "3 (v0.4.0)"
---

# #059 — Reclamar una captura (#132)

**Iteración:** 3 (v0.4.0)  ·  **Segunda tanda (3 de 3)**

## Hecho
- **Email opcional** al capturar sin cuenta (viene de la #131): se envía el enlace en el momento y no se guarda; solo queda el hash del token (`claim_token_hash`) y la caducidad, 30 días.
- **`/claims/{token}`:** sin sesión, «Crear una cuenta» o «Ya tengo cuenta», y vuelve aquí (también después de verificar el email). Con sesión, «Quedarme la captura». Un solo uso.
- **`ClaimCapture`:** la captura y el libro pasan al miembro.
- **Decisión del PO al revisar:** el invitado tiene su oportunidad de hacerse cuenta mientras tenga el libro. Si alguien lo mueve después, o si él mismo dice que ya lo ha dejado, la pierde: el enlace no sirve (o no se pide el email) y la captura se queda como «un invitado». Así sobran el caso «la captura es tuya, pero el libro no» y adivinar qué liberación iba con qué captura.
- **Correo en producción:** zBooks no guarda el email del invitado, pero el proveedor de envío guarda un registro técnico unos días. Pendiente para el despliegue (v0.6.0): retención mínima y contarlo en la política de privacidad. Cómo probar los emails en local, en la guía del desarrollador (Mailpit).
- 423 tests.

## Siguiente paso
Todas las historias de la v0.4.0 hechas. Queda cerrar la iteración: probar el ciclo entero, maquetas de captura al día y retro.

---

← [#058 — Capturar: un solo «dónde» (#145)](2026-11-28-058-capturar-un-solo-donde-145.md) · [#060 — El ciclo entero en un test y maquetas al día (#151)](2026-11-28-060-el-ciclo-entero-en-un-test-y-maquetas-al-dia-151.md) →
