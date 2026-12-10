---
tipo: diario
fecha: 2026-11-05
sesion: 35
iteracion: "1 (v0.2.0)"
---

# #035 — Portada: «Cómo funciona» como ciclo (#91)

**Iteración:** 1 (v0.2.0)

## Hecho
- La ruta discontinua de «Cómo funciona» vuelve del paso 3 al 1 rodeando los pasos por debajo, con una punta de flecha que entra en el paso 1: quien encuentra el libro lo vuelve a liberar.
- Menos guiones y más separados (4 px de trazo y 12 de hueco).

## Aprendido
- Un `<svg>` es un elemento «reemplazado»: con `position: absolute`, `left` + `right` o `top` + `bottom` no lo estiran; necesita `width` y `height` explícitos.
- Con `preserveAspectRatio="none"` las coordenadas van en % del bloque, pero `vector-effect="non-scaling-stroke"` mantiene el grosor y los guiones en píxeles.

---

← [#034 — Fotos de perfil con 403: el enlace `public/storage` (#89)](2026-11-05-034-fotos-de-perfil-con-403-el-enlace-public-storage-8.md) · [#036 — El perfil deja de ser público (#93)](2026-11-06-036-el-perfil-deja-de-ser-publico-93.md) →
