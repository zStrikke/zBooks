# Diario de desarrollo — zBooks

> Equipo: Yo (product owner + dev) y Claude (dev + arquitecto).
> Una nota por sesión de trabajo. Las decisiones importantes se registran además como ADR en [`adr/`](../../adr/README.md).

## Cómo se escribe una sesión

1. Crea `AAAA-MM-DD-NNN-titulo-corto.md` en esta carpeta, con el número siguiente al de la última sesión (`NNN`, tres cifras) y el título en minúsculas, sin acentos y con guiones.
2. Copia la plantilla de abajo, con su frontmatter.

```markdown
---
tipo: diario
fecha: AAAA-MM-DD
sesion: NNN
iteracion: "vX.Y.Z"
---

# #NNN — Título corto

**Iteración:** X  ·  **Duración:** ~h

## Objetivo de la sesión
## Hecho
## Decisiones (→ ADR si aplica)
## Problemas / bloqueos
## Aprendido
## Siguiente paso
```

Las notas se ordenan solas por el nombre, de la más antigua a la más reciente. La última es la que dice dónde lo dejamos.
