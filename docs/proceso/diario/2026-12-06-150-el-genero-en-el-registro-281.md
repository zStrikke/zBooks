---
tipo: diario
fecha: 2026-12-06
sesion: 150
iteracion: "v0.7.x (consolidación)"
---

# #150 — El género en el registro (#281)

**Iteración:** v0.7.x (consolidación)  ·  **Mejora**

## Hecho
- **`App\Enums\Gender`** (`female`, `male`, `unspecified`) y la columna `users.gender`, con `CHECK`. Las cuentas que ya había quedan en `unspecified`, y después la columna se queda sin valor por defecto: un alta que se salte el registro falla. La factory, la demo y el admin de desarrollo lo ponen a propósito.
- **Registro:** «Género» con las tres opciones, obligatorio («Elige una opción»), en `CreateNewUser`. No se puede cambiar después: no va en Mi cuenta.
- **`Level::label(Gender)` y `Badge::label(Gender)`:** las formas en femenino llevan su propia clave de traducción (`Reader (female)`…), porque el inglés no tiene género. Las insignias neutras no cambian.
- **Dónde se nota:** el perfil (Tu nivel y la vitrina), la ficha de socio (anverso y reverso) y el aviso de logros, siempre con el género de la persona dueña.
- **Tests:** el registro guarda el género y sin él da error; las 6 formas de los niveles y las de las insignias; el perfil y los avisos de una lectora en femenino, sin enseñar el género; el `CHECK` en `EnumsEnBaseDeDatosTest`.
- Captura del registro real: igual que la maqueta.

## Siguiente paso
#293: descargar la ficha de socio para imprimir.

---

← [#149 — Maquetas y refinamiento: el género y la ficha para imprimir (#281, #293)](2026-12-06-149-maquetas-del-genero-y-la-ficha-281-293.md) · [#151 — Descargar la ficha de socio (#293)](2026-12-06-151-descargar-la-ficha-de-socio-293.md) →
