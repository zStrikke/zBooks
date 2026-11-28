# Aprendizajes

Lo que vamos aprendiendo en zBooks y queremos llevarnos a futuros proyectos. Sale de las retrospectivas (en el [diario](DIARIO.md)) y se repasa al empezar cada una.

## Preguntas para una retro

1. **¿Funcionaron las acciones de la retro anterior?** Va primero: una retro que no revisa la anterior se queda en buenos propósitos.
2. **¿Qué decisiones tuvimos que cambiar después de construirlas, y qué nos habría hecho verlas antes?**
3. **¿Qué fallos llegaron al PO (o a producción), y por qué no los pillamos antes?**
4. **¿El ritmo es sostenible?** ¿Da tiempo a revisar bien o se fusiona por confianza?
5. **¿Estamos más cerca del objetivo** (la frase del MVP)? ¿Qué falta para que alguien lo use de verdad?
6. **¿Qué herramienta o paso del proceso sobra o falta?**

Y para cerrar: como mucho **tres acciones**, concretas y con responsable. Las que funcionen pasan a las lecciones de abajo.

## Lecciones

Entre paréntesis, la versión en la que salieron.

### Alcance y producto

- **El MVP en una frase, y usarla como filtro** de cada idea: ¿ayuda a la frase o no? (v0.2.0)
- **Las ideas nuevas van a una issue, no a la iteración en curso.** Ajustar lo que ya está en el alcance sí vale. (v0.2.0)
- **Reservar basta.** Lo caro de cambiar después es el modelo de datos y la privacidad: eso se piensa antes y va a un ADR. Las funcionalidades se apuntan, no se construyen antes de tiempo. (v0.2.0)
- **En decisiones de producto y privacidad, preguntar antes de construir.** Cada vez que no se hizo, hubo que dar marcha atrás. (v0.1.0, v0.2.0, v0.3.0)
- **En cada historia con datos, preguntar de quién es cada cosa** (en zBooks, qué es de la obra y qué del ejemplar) y qué pasa al crearla, cambiarla y compartirla. (v0.3.0)
- **Cuando un ADR cambia el comportamiento, revisar los criterios de las issues abiertas** a las que afecta. (v0.3.0)

### Proceso

- **Diseñar antes de programar**, y cada pantalla en móvil y en escritorio. (v0.2.0, v0.3.0)
- **Una sola PR abierta a la vez:** varias en paralelo acaban en conflictos (en el diario, el CHANGELOG…). (v0.2.0)
- **Una vez una PR está «lista para revisar», no se le sube nada más.** Antes de subir, comprobar que sigue abierta; si ya está fusionada, abrir otra desde la rama principal. (v0.3.0)
- **Cada rama sale de la rama principal recién actualizada.** (v0.1.0)
- **En cada cierre, comprobar que el diario, las issues y la documentación no se han quedado desfasados.** (v0.1.0)

### Calidad

- **Validar los tests rompiendo el código a propósito:** un test que nunca ha fallado no demuestra nada. (v0.1.0)
- **Decir «funciona» solo después de probarlo tras el último cambio**, y que los tests de las vistas recorran todas sus ramas (con datos y sin datos). (v0.3.0)
- **Marcar en el código los tests críticos** (seguridad, privacidad, datos), no en una lista aparte. (v0.3.0)
- **Ningún test sale a internet:** las llamadas externas se simulan siempre. (v0.3.0)
- **La CI se puede romper sin tocar código:** los avisos de seguridad de las dependencias llegan solos. Hay que vigilarlos (#104). (v0.2.0)
- **Leer la salida entera de un comando:** un `npm run build` falló sin avisar y las capturas salieron con el CSS viejo. (v0.2.0)

### Entorno

- **Un comando que pone el entorno al día después de un pull** y dice qué ha hecho (`make post-pull`), en vez de una lista de pasos para recordar. (v0.2.0)
- **Los mismos checks en local que en la CI** (`make check`), para que «en local pasa» signifique algo. (v0.1.0)
