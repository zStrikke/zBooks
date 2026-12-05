---
tipo: nota
fecha: 2026-12-03
---

# Perspectivas de usuario y de negocio

Ejercicio del 2026-12-03 (#253): ponerse en la piel de distintos tipos de usuario y de quien gestionaría o haría crecer zBooks. Parte de la v0.6.0-dev y de la demo de Barcelona (`make demo`). Sirve de referencia para refinar las próximas iteraciones; no es un compromiso de alcance. La pregunta filtro sigue mandando: *¿esto ayuda a que un libro llegue a su siguiente lector?* ([alcance del MVP](2026-11-28-alcance-mvp.md)).

## Usuarios

| Perfil | Lo que le gusta | Lo que le chirría | Qué mejoraría o añadiría |
|---|---|---|---|
| **Jubilado/a, 70 años, poco digital** | Capturar sin cuenta. La portada explica todo en tres pasos. La etiqueta con QR. | Si no usa el QR, tiene que teclear el ZBID (guiones, mayúsculas). Desde el QR llega a la ficha, no a «Capturar». Mapas con chinchetas, círculos y «?» difíciles de leer. Textos pequeños. | Del QR a «Lo he encontrado» en un toque (#254). Botones grandes. Una versión imprimible del viaje para enseñarla a los nietos. |
| **Adolescente, 16 años** | La foto del sitio y la idea del libro perdido por la ciudad, con algo de *geocaching*. | Ni insignias ni retos ni nada que compartir (la gamificación llega en la v0.7.0). Puede capturar sin cuenta, pero para registrar necesita una. | Compartir el viaje en redes (#256). Retos («libera 3 este mes»). Aviso cuando su libro cambia de ciudad. |
| **Entusiasta lector/a, 35 años** | Ver los km y el viaje de sus libros. Reseñas por ejemplar con la media de la obra. El email cuando capturan su libro. | No hay búsqueda por título o autor ni lista de deseos. «Libros cerca» pide cuenta. | Lista de deseos con aviso («hay un *Rayuela* a 800 m»). Seguir un libro que no es suyo. Estadísticas personales (km, países, lectores). |
| **Curioso/a que se encuentra un libro** | Llegar desde la etiqueta, ver de dónde viene y contarlo sin registrarse: el gran acierto. | Si la etiqueta se ha borrado, se pierde. Tras capturar no queda claro el «¿y ahora qué?». «Libros cerca» le manda al login. | Pantalla final con tres caminos: «Léelo y libéralo», «Quédatelo», «Pásaselo a alguien». Recordatorio opcional por email a las tres semanas para liberarlo. «Libros cerca» sin cuenta (#255). |
| **Escéptico/a de la privacidad** | ADR-0010: nunca quién ni la hora exacta. Reseñas firmadas «un lector». La ficha que se abre desde «Libros cerca» no enseña el ZBID (ADR-0022), aunque `/b/{ZBID}` sigue siendo pública con él. Fotos sin EXIF y aviso de que la foto puede enseñar el sitio cuando no se da el punto exacto. | El punto exacto de la liberación. Las fotos del sitio pueden enseñar caras, matrículas o portales. ¿Quién ve su email? | Ampliar el aviso de la foto a todas las subidas («sin caras ni portales»). Página de privacidad en lenguaje llano. |
| **Detractor/a («esto es basura en la calle»)** | Un libro sin movimiento pasa a perdido a los 12 meses. Reportes y moderación. | Libros mojados en un banco, abandono, spam de invitados. «Otra app para lo que ya hace la estantería del barrio.» | Recomendar sitios cubiertos y puntos oficiales (zonas ZBZ) en bibliotecas, cafeterías o estaciones. Enseñar el impacto: libros reutilizados, papel y CO₂ evitados. |
| **Persona con discapacidad visual** | El enlace «Saltar al contenido» y una estructura semántica. | Información que solo da el mapa. Fotos sin una descripción escrita por quien las sube. | El viaje también como lista de texto completa. Campo «describe la foto». Auditoría con lector de pantalla. |
| **Familia o docente** | Una actividad educativa: geografía, lectura, ciudadanía. | Menores y cuentas: ¿edad mínima? No se pueden agrupar los libros de una clase. | Grupos o colecciones (una clase, un club de lectura) con su propio mapa. Modo escolar sin datos personales. |

## Administración y negocio (hipotético)

El proyecto es personal y académico; esto es un ejercicio de producto, no un plan.

| Rol | Objetivos | Lo que ya ayuda | Qué faltaría o cómo sacarle provecho |
|---|---|---|---|
| **Administrador/moderador** | Contenido limpio, poco trabajo manual, nada de spam. | Panel Filament, reportes con ocultado automático (ADR-0021), antispam de invitados, tarea nocturna de perdidos. | Cola de moderación de fotos (son el mayor riesgo). Métricas de abuso por IP. Vetar usuarios. Registro de acciones de los moderadores. |
| **Fundador** | Masa crítica en una ciudad, retención y una comunidad que se mueva sola. | El ciclo funciona de principio a fin. La demo de Barcelona vende bien la idea. Código abierto. | Empezar por un barrio (Gràcia) con 5 a 10 puntos físicos aliados. Métrica estrella: capturas por libro liberado. Embudo: liberación → captura → nueva liberación. |
| **Comercial** | Ingresos sin romper la confianza (privacidad, gratuidad). | Las zonas y los puntos encajan con comercios. Las reseñas generan contenido. | Puntos patrocinados (cafeterías, librerías, coworkings) con su placa. Ayuntamientos y bibliotecas: campañas de Sant Jordi o el Día del Libro e informes de impacto. Editoriales: liberar ejemplares promocionales y medir su recorrido. Empresas: RSC y *team building*. Etiquetas físicas resistentes. Afiliación con el ISBN, con cuidado: choca con la filosofía. |
| **Analista de datos** | Entender el uso. | El diario con ubicaciones y PostGIS. | Panel anónimo y agregado: mapas de calor de liberaciones, tiempo medio hasta la captura, tasa de perdidos por tipo de sitio. Vendible a ayuntamientos sin datos personales. |

## Lo que priorizamos

Las tres mejoras con más efecto en casi todos los perfiles, como propuestas en *Post-MVP · sin ordenar*:

1. **Del QR a capturar en un toque** (#254): es la puerta de entrada.
2. **«Libros cerca» sin cuenta**, con una ubicación aproximada (#255): el gancho para el curioso.
3. **Compartir el viaje en una tarjeta** (#256): crecimiento gratis y motivación para liberar.

El resto de ideas queda aquí para los refinamientos; si alguna se quiere hacer, va a su issue.
