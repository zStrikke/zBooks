---
tipo: adr
numero: 15
estado: aceptado
fecha: 2026-11-28
---

# ADR-0015: Formato del ZBID: 8 caracteres aleatorios en Base32 de Crockford

- **Estado:** Aceptado (2026-11-28, PO)
- **Fecha:** 2026-11-28
- **Decisores:** PO, Claude

## Contexto

El ZBID identifica cada ejemplar físico para siempre (RF-08). Se imprime en la etiqueta, se escribe a mano al encontrar un libro y va en la URL corta del QR (`/c/{ZBID}`).

En el refinamiento de la v0.3.0 se decidió que **se pueda capturar sin cuenta** (épica #21). Eso convierte al ZBID en la primera barrera contra el spam: si no se puede adivinar, solo puede capturar quien tiene el libro en la mano. El análisis ya lo apuntaba como riesgo («Abuso de captura de ZBID: ZBID no predecible»).

Requisitos:
- Imposible de adivinar o recorrer.
- Fácil de leer en una etiqueta gastada y de escribir en el móvil.
- Corto, para que quepa grande en la etiqueta.

## Opciones consideradas

1. **Secuencial** (`ZB-000123`), como BookCrossing: corto, pero se recorre en minutos. Descartado por el spam.
2. **UUID o ULID:** imposible de adivinar, pero 26–36 caracteres a mano es inviable.
3. **Aleatorio corto en Base32 de Crockford:** alfabeto de 32 símbolos sin `I`, `L`, `O` ni `U`, pensado para que lo escriban personas.
4. **Aleatorio con dígito de control:** como el 3, más un carácter que detecta erratas.

## Decisión

Elegimos la **opción 3**: **8 caracteres** en Base32 de Crockford, generados con `random_int` (criptográfico), y mostrados como **`XXXX-XXXX`** (por ejemplo `7K3M-Q9TD`).

- **Espacio:** 32⁸ ≈ 1,1 × 10¹² códigos. Con un millón de libros registrados, acertar uno al azar es 1 entre un millón por intento; con el límite de intentos por IP (épica #21) no merece la pena probar.
- **Al leerlo se normaliza:** mayúsculas, sin guiones ni espacios, `O → 0` e `I`/`L → 1`. Así `7k3m q9td` o `7K3MQ9TD` funcionan igual.
- **Se guarda sin guion** (`char(8)`, índice único). El guion es solo para mostrarlo.
- **Nunca se reutiliza.** Si hay colisión al generarlo, se vuelve a generar.
- **Sin dígito de control** de momento: una errata casi siempre da un ZBID que no existe y se ve al momento. Si al capturar hay muchos fallos por erratas, se añade un noveno carácter (la especificación de Crockford ya lo prevé) sin cambiar los códigos existentes.

## Consecuencias

**Positivas**
- La captura sin cuenta tiene una barrera natural sin captcha.
- Cabe grande en la etiqueta y se dicta bien («siete, ka, tres, eme…»).

**Negativas / riesgos**
- No dice nada del libro ni del orden de registro (es a propósito).
- Las colisiones son posibles, aunque rarísimas: el reintento es obligatorio y está probado.

**Seguimiento**
- Implementado en la #107: `App\Books\Zbid` (leer y mostrar) y `App\Books\ZbidGenerator` (generar, con reintento). El índice único y el «nunca se reutiliza» llegan con la tabla `books` (#108).
- Medir las capturas fallidas por ZBID inexistente cuando llegue la v0.4.0.

## Referencias

- RF-08, RF-09, RF-12 · Issue #107 · Épica #21 · ADR-0010
- [Crockford's Base32](https://www.crockford.com/base32.html)
