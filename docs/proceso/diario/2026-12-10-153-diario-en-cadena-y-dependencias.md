---
tipo: diario
fecha: 2026-12-10
sesion: 153
iteracion: "v0.8.0 (consolidación)"
---

# #153 — El diario en cadena y las dependencias al día

**Iteración:** v0.8.0 (consolidación)  ·  **Mantenimiento**

## Hecho
- **#353 fusionada** (#352): la consolidación es la v0.8.0. Faltaba la issue: la rama se creó sin número.
- **El CI en rojo no era nuestro:** PHP Insights encontró 30 avisos de seguridad en dependencias publicados después del 6 de diciembre. Actualizadas (Laravel 13.46.0, Guzzle, Carbon, spomky-labs, webauthn, Symfony 8.2.1).
- **Dos avisos de Laravel en Packagist están mal escritos** (`|` en vez de `,` en el rango) y marcan todas las versiones. Se ignoran en `composer.json`; como Insights no deja ignorarlos, su comprobación de seguridad se apaga y la hace `composer audit` en el CI. Un paso avisa con un *warning* cuando Packagist los corrija: entonces, #354.
- **Obsidian:** las notas diarias y las bases sin nombre salen al pulsar sus botones; no hacen falta y se borran a mano.
- **El diario, en cadena** (#355): cada nota acaba con un enlace a la anterior y a la siguiente, para el grafo de Obsidian. Sin script: la regla, en CLAUDE.md y en el README del diario.

## Aprendido
- Una base de avisos también tiene erratas: un rango mal escrito puede bloquear todas las versiones de un paquete.

## Siguiente paso
La release `v0.8.0` y la retrospectiva.

---

← [#152 — La consolidación es la v0.8.0](2026-12-06-152-la-consolidacion-es-la-v0.8.0.md) · [#154 — La documentación, revisada contra el código](2026-12-10-154-documentacion-revisada-contra-el-codigo.md) →
