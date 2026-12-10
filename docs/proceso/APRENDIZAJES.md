# Aprendizajes

Lo que vamos aprendiendo en zBooks y queremos llevarnos a futuros proyectos. Sale de las retrospectivas (en el [diario](diario/README.md)) y se repasa al empezar cada una.

## Preguntas para una retro

1. **¿Funcionaron las acciones de la retro anterior?** Va primero: una retro que no revisa la anterior se queda en buenos propósitos.
2. **¿Qué decisiones tuvimos que cambiar después de construirlas, y qué nos habría hecho verlas antes?**
3. **¿Qué fallos llegaron al PO (o a producción), y por qué no los pillamos antes?**
4. **¿El ritmo es sostenible?** ¿Da tiempo a revisar bien o se fusiona por confianza?
5. **¿Estamos más cerca del objetivo** (la frase del MVP)? ¿Qué falta para que alguien lo use de verdad?
6. **¿Qué herramienta o paso del proceso sobra o falta?**

Y para cerrar: como mucho **tres acciones**, concretas y con responsable. Las que funcionen pasan a las lecciones de abajo.

## Preguntas para empezar un refinamiento

1. **¿Qué tramo del objetivo (la frase del MVP) cubre esta versión, y cómo sabremos que está hecho?** Una demo de una línea: «registro un libro y veo su ZBID».
2. **¿Qué es básico y lo estamos dando por hecho?** Lo central del producto (en zBooks, los libros) antes que lo que lo rodea.
3. **¿Qué entra y qué no?** Cada idea pasa por la frase; lo que no la ayuda va al backlog.
4. **En cada historia con datos: ¿de quién es cada dato, y qué pasa al crearlo, cambiarlo, compartirlo y borrarlo?**
5. **¿Qué es público y qué es privado? ¿Quién puede ver y hacer cada cosa?**
6. **¿Qué decisiones de producto hay que tomar antes de programar?** Se apuntan y se preguntan en el refinamiento, no a mitad.
7. **¿Qué ADRs e issues abiertas afectan o se quedan desfasados con lo que vamos a hacer?**
8. **¿Qué pantallas hay que diseñar (en móvil y en escritorio) y qué servicios externos intervienen?**
9. **¿Cabe en una iteración con un ritmo que deje revisar bien?**
10. **¿Qué pasa en el mundo real sin que la web se entere?** Un libro se mueve aunque nadie lo marque: el modelo tiene que aguantarlo (refinamiento de la v0.4.0).
11. **¿De dónde sale hoy cada dato que va a enseñar una pantalla, y qué pieza del sistema lo hace funcionar?** Comprobado en el código, no de memoria. Si ningún formulario guarda el dato o la pieza no existe, la historia no tiene con qué funcionar (retro de la v0.5.0, #173; retro de la v0.6.0: el `scheduler` que la nota daba por hecho, #225).

## Lecciones

Entre paréntesis, la versión en la que salieron.

### Alcance y producto

- **El MVP en una frase, y usarla como filtro** de cada idea: ¿ayuda a la frase o no? (v0.2.0)
- **Las ideas nuevas van a una issue, no a la iteración en curso.** Ajustar lo que ya está en el alcance sí vale. (v0.2.0)
- **Reservar basta.** Lo caro de cambiar después es el modelo de datos y la privacidad: eso se piensa antes y va a un ADR. Las funcionalidades se apuntan, no se construyen antes de tiempo. (v0.2.0)
- **En decisiones de producto y privacidad, preguntar antes de construir.** Cada vez que no se hizo, hubo que dar marcha atrás. (v0.1.0, v0.2.0, v0.3.0)
- **En cada historia con datos, preguntar de quién es cada cosa** (en zBooks, qué es de la obra y qué del ejemplar) y qué pasa al crearla, cambiarla y compartirla. (v0.3.0)
- **Cuando un ADR cambia el comportamiento, revisar los criterios de las issues abiertas** a las que afecta. (v0.3.0)
- **Lo básico del objeto central primero:** en zBooks, la búsqueda por ISBN acabó siendo la fuente de la verdad y se había dejado para el final. (v0.3.0)
- **Un estado responde a una sola pregunta.** El del libro es «¿quién lo tiene?»; el sitio y el tiempo van en el diario. Mezclarlos complicó el modelo hasta que se separó. (v0.4.0)
- **Una historia sin datos de dónde salir no es una historia:** «sin especificar por tu zona» (#173) salió del MVP al llegar a ella, porque ningún libro liberado tiene solo la ciudad. (v0.5.0)
- **La privacidad del ciclo se repasa en cada dato nuevo que se enseña junto al libro:** una reseña firmada con el nombre revelaría quién tuvo el ejemplar (ADR-0010, #221). (v0.6.0)
- **Cada historia se repasa contra todos los estados del modelo**, no solo el habitual: «perdido» se pensó para el libro liberado y también le pasa al que tiene un invitado (#225). (v0.6.0)
- **Antes de afinar un caso límite, preguntar para qué se usa:** la demo solo sirve para enseñarlo, y empezar de cero cada vez quitó el problema entero (#245). (v0.6.0)
- **Simplificar el caso raro antes de construirlo:** el invitado que reclama su captura solo puede hacerlo mientras tiene el libro. Cubrir todos los caminos costaba más de lo que aportaba. (v0.4.0)

### Proceso

- **La versión dice lo que trae:** una consolidación con funciones nuevas no es un parche; se publicó como v0.8.0 y el plan se corrió una versión (`CONTRIBUTING.md` §6). (v0.8.0)
- **El ritmo de las PRs lo marca quien las revisa:** 30 PRs en 35 horas dejan revisar poco. El PO repartirá la carga en el tiempo para revisarlas y comentarlas en la propia PR. (v0.8.0)
- **Diseñar antes de programar**, y cada pantalla en móvil y en escritorio. (v0.2.0, v0.3.0)
- **Una sola PR abierta a la vez:** varias en paralelo acaban en conflictos (en el diario, el CHANGELOG…). (v0.2.0)
- **Una vez una PR está «lista para revisar», no se le sube nada más.** Antes de subir, comprobar que sigue abierta; si ya está fusionada, abrir otra desde la rama principal. (v0.3.0)
- **Cada rama sale de la rama principal recién actualizada.** (v0.1.0)
- **Un ritmo que deje revisar:** cada PR dice dónde mirar con calma (privacidad, datos, decisiones); si no da tiempo a revisar eso, se baja el ritmo. Confiar sin revisar no es revisar. (v0.3.0)
- **En cada cierre, comprobar que el diario, las issues y la documentación no se han quedado desfasados.** (v0.1.0)
- **Las reglas que importan, escritas y comprobadas por una herramienta**, no en la memoria de un chat: `CLAUDE.md`, el hook de pre-push y la protección de rama. (v0.4.0)
- **Probar en local lo que se toca y dejar la suite entera a la CI**, salvo en cambios transversales. (v0.4.0)
- **Autonomía después de un buen refinamiento:** con las maquetas recorridas con un caso real, una PR por historia y parando en cada una, la iteración avanzó sin trabajo tirado. Solo hubo que parar para una decisión (#173). (v0.5.0)
- **Una vía corta para las ideas espontáneas** (plantilla «Propuesta»): se proponen, se revisan y, si encajan, entran en un hito. No se cuelan en la iteración en curso. (v0.5.0)
- **Una idea que entra a mitad de iteración pasa por un refinamiento corto en su issue y por sus maquetas**, como cualquier historia: las fotos en el diario (#217) entraron así sin descarrilar nada. (v0.6.0)
- **Una regla que necesita excepciones desde el primer día es una directriz:** se escribe como tal y se cuida en la revisión, no con un test lleno de excepciones (ADR-0020, retirado). (v0.6.0)
- **Antes de programar una propuesta aprobada, releer sus comentarios:** la revisión puede haber cambiado el plan de la descripción. (v0.6.0)
- **Una decisión que deja algo a medias se enseña con el resultado completo delante:** cambiar `/u/` a `/user/` dejando `/b/` y `/c/` se decidió, se programó y se descartó al verlo junto (#286). (v0.7.0)
- **Después de cada release, un hito de consolidación (`v0.X.x`):** al recorrer la web con la iteración terminada salen detalles de UX que no son de ninguna historia; mezclarlos en la siguiente iteración la desdibuja. (v0.7.0)

### Calidad

- **Las bases de avisos de seguridad también tienen erratas:** un rango mal escrito (`|` en vez de `,`) marcó como vulnerables todas las versiones de Laravel y bloqueó la CI. Se ignora con su motivo y un paso de la CI avisa cuando lo corrigen (#354); Packagist lo arregló en horas. (v0.8.0)
- **La documentación se queda vieja por los bordes:** lo que se escribió hace varias iteraciones y nadie volvió a abrir (un diagrama con una Action renombrada, un ER sin tablas nuevas). Antes de cerrar, revisarla contra el código, con comprobaciones mecánicas primero (#358). (v0.8.0)
- **Validar los tests rompiendo el código a propósito:** un test que nunca ha fallado no demuestra nada. (v0.1.0)
- **Decir «funciona» solo después de probarlo tras el último cambio**, y que los tests de las vistas recorran todas sus ramas (con datos y sin datos). (v0.3.0)
- **Marcar en el código los tests críticos** (seguridad, privacidad, datos), no en una lista aparte. (v0.3.0)
- **Ningún test sale a internet:** las llamadas externas se simulan siempre. (v0.3.0)
- **La CI se puede romper sin tocar código:** los avisos de seguridad de las dependencias llegan solos. Hay que vigilarlos (#104). (v0.2.0)
- **Leer la salida entera de un comando:** un `npm run build` falló sin avisar y las capturas salieron con el CSS viejo. (v0.2.0)
- **Un renombrado automático se comprueba ejecutando el código, no compilándolo:** el script de la #163 rompió una ruta, un ancla y los mapas, y ni `vite build` ni `node --check` lo vieron. Lo vieron la CI, el PO y el primer test de navegador. (v0.5.0)
- **Un test de navegador para lo que pinta JavaScript:** cazó a la primera un mapa roto que ningún test de PHP podía ver (#167). (v0.5.0)
- **Un `return` silencioso esconde fallos.** Cuando algo «no hace nada» y no hay error, buscar los retornos tempranos. Y los tests de PHP no ven el JavaScript (#164). (v0.4.0)
- **Un dato que es prueba de posesión se busca en todo el HTML que sale, no solo donde se pinta:** el ZBID estaba también en la cabecera del diario y en varios enlaces (#230). (v0.6.0)
- **Mirar en el navegador lo que cambia en pantalla:** dos claves de aviso salieron en crudo y solo se vieron ahí (#221, #224). Lo que se repite pasa a una herramienta o a un arreglo de raíz (#259). (v0.6.0)
- **Los efectos secundarios, con eventos de dominio:** puntos, niveles e insignias se colgaron de los eventos sin tocar las Actions, y la demo los lanza por el mismo camino que la web, así que no puede mentir (ADR-0023, #272). (v0.7.0)
- **Un evento `ShouldDispatchAfterCommit` dentro de una transacción grande espera a que termine:** la demo envuelta en una transacción sacaba todos los eventos al final y con la hora de ahora (#272). (v0.7.0)
- **Fusionar confiando en las pruebas en local no es revisar:** la retro de la v0.7.0 lo destapó con 13 PRs en 14 horas. Revisar tiene que costar poco: comentarios etiquetados en las líneas clave y capturas (`CONTRIBUTING.md` §5). (v0.7.0)
- **Una revisión automática antes de abrir la PR** (`/code-review`) cazó lo que se había escapado: permisos con comodín y una variable del `Makefile` que podía ejecutar comandos en el PC (#202, #206). (v0.6.0)

### Entorno

- **Un comando que pone el entorno al día después de un pull** y dice qué ha hecho (`make post-pull`), en vez de una lista de pasos para recordar. (v0.2.0)
- **Los mismos checks en local que en la CI** (`make check`), para que «en local pasa» signifique algo. (v0.1.0)
- **El entorno de quien programa tiene que poder pasar los tests**, aunque haya que compilar PHP: sin él, la CI se convierte en el único test y los fallos llegan tarde (v0.5.0).
- **Las extensiones que pide una dependencia, comprobadas por un test:** la CI y el entorno de Claude traían `ext-sockets` sin pedirla y solo Docker falló (#189). (v0.5.0)
- **Se programa en la terminal, con el Docker del PO:** el «primero el test» se cumple de verdad y no hay que montar entornos en cada sesión. La app de escritorio, para pensar: refinamiento, maquetas y revisiones (#202). (v0.6.0)
