---
tipo: diario
fecha: 2026-11-06
sesion: 36
iteracion: "1 (v0.2.0)"
---

# #036 — El perfil deja de ser público (#93)

**Iteración:** 1 (v0.2.0)

## Hecho
- **`/u/{username}`** pide sesión y email verificado, y solo lo ve el propio miembro. La regla está en `App\Policies\UserPolicy::viewProfile`, preparada para que la #37 añada a los amigos.
- **404 para todos los demás,** igual que el de un username que no existe. La comprobación va antes de la redirección al username canónico: si no, el 301 de `/u/zstrikke` confirmaría que `zStrikke` existe.
- **Textos:** Mi cuenta deja de hablar de «perfil público». Revisión del ADR-0010.
- `PerfilPublicoTest` pasa a `PerfilTest`, con los casos de quién lo ve (4 tests nuevos, 189 en total).

## Decisiones
- **El PO cierra el perfil:** zBooks no es una red para que desconocidos se busquen; lo que se comparte son los libros. Abrirlo a amigos llega con la #37.
- **404 y no 403:** un 403 diría «existe, pero no puedes verlo».

---

← [#035 — Portada: «Cómo funciona» como ciclo (#91)](2026-11-05-035-portada-como-funciona-como-ciclo-91.md) · [#037 — Menú de usuario en la cabecera (#95)](2026-11-06-037-menu-de-usuario-en-la-cabecera-95.md) →
