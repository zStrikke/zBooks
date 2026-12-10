---
tipo: diario
fecha: 2026-12-02
sesion: 101
iteracion: "5 (v0.6.0)"
---

# #101 — La demo empieza de cero cada vez (#245)

**Iteración:** 5 (v0.6.0)

## Hecho
- **#242 y #244 fusionadas:** la #223 (reportar) queda cerrada y el estándar de estilo, escrito.
- **Rama `tmp/demo-ngrok`** rehecha sobre el `master` actual, con sus dos commits temporales (proxy y email verificado), sin upstream para no subirla por error.
- **#245:** al rehacer la demo, `make demo` fallaba con una reseña en uno de sus libros (clave foránea). Primer arreglo: borrar también reseñas y reportes en `DemoSeeder::clear()`; la code review encontró otro caso del mismo tipo (una obra compartida con un libro ya borrado).
- **Decisión del PO:** la demo solo se usa para enseñarlo antes de tener datos de verdad, así que no hay nada que proteger. `make demo` llama a `zbooks:demo --fresh`, que comprueba que no es producción y solo entonces hace `migrate:fresh --seed`; `clear()` desaparece. El comando solo, si ya hay una demo, avisa y pide `make demo`.

## Aprendido
- `migrate:fresh` dentro del comando rompía los tests: abre otra conexión, se sale de la transacción de `RefreshDatabase` y los datos pasan de un test al siguiente. Por eso los tests no usan `--fresh`; solo comprueban que en producción no borra nada.
- Antes de afinar un caso límite, preguntar para qué se usa: aquí la respuesta quitaba el problema entero.

## Siguiente paso
El PO fusiona la PR de la #245 → retirar un libro deteriorado (#224).

---

← [#100 — El estándar de estilo, escrito (#243)](2026-12-01-100-el-estandar-de-estilo-escrito-243.md) · [#102 — Retirar un libro de zBooks (#224)](2026-12-02-102-retirar-un-libro-de-zbooks-224.md) →
