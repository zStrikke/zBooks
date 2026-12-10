---
tipo: diario
fecha: 2026-11-30
sesion: 86
iteracion: "5 (v0.6.0)"
---

# #086 — El enlace de reclamación, dentro de la captura (#195, PR 3)

**Iteración:** 5 (v0.6.0)

## Hecho
- **`CaptureBook` envía el enlace para reclamar** la captura (#132), en su transacción, si un invitado se lo queda y deja su email. La API lo tendrá sin repetirlo. El controlador sabe si se envió por el token de la entrada (`claim_token_hash`), sin repetir la regla.
- **El antispam de los invitados, en la capa HTTP:** `GuestCaptureGuard` pasa de `app/Books` a `App\Http\Antispam` (lee la petición, no es vocabulario del dominio) y lo llama `CaptureBookRequest::passedValidation()`, en el mismo momento que antes: después de validar. No va en `App\Http\Requests` porque el test de arquitectura exige que todo ahí sea un FormRequest.
- **`BookController::capture`** queda en recibir, llamar y redirigir.
- Tests nuevos en `ReclamarCapturaTest`: la Action, llamada directamente, envía el enlace al invitado que se lo queda, y a nadie más. Diagrama 04 y ADR-0019 al día.
- **Repaso de la PR 4:** los demás controladores ya siguen la directriz (reciben, llaman a una Action o a una lectura sencilla, devuelven). Solo un comentario desfasado en `ZbidSearchController`, corregido aquí. **Propuesta: no hacer la PR 4 y cerrar la #195 con esta.**

## Aprendido
- `make test c="--filter=A|B"` rompe: el `$(c)` del Makefile va sin comillas y la shell lee el `|` como una tubería (lo avisó `/code-review` en la #203). Se esquiva con `c="'--filter=A|B'"`.

## Siguiente paso
El PO revisa y fusiona → decide si la #195 se cierra sin la PR 4 → refinamiento de la v0.6.0.

---

← [#085 — Claude en la terminal: Boost, permisos, hook de inicio y navegador en local (#202)](2026-11-30-085-claude-en-la-terminal-boost-permisos-hook-de-inici.md) · [#087 — `$(c)` sin comillas en el Makefile y cierre de la #195 (#206)](2026-11-30-087-c-sin-comillas-en-el-makefile-y-cierre-de-la-195-2.md) →
