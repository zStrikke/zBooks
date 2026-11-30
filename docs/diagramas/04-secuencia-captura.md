# 04 · Secuencia: capturar un libro (CU-03)

Caso: un **miembro** encuentra un libro e introduce su ZBID.

> Al día con la #130, la #131 y la #133 (v0.4.0). Puntos e insignias, después del MVP.

```mermaid
sequenceDiagram
    autonumber
    actor U as Miembro
    participant C as BookController
    participant A as CaptureBook<br/>(Action)
    participant DB as PostgreSQL
    participant N as Nominatim
    participant Q as Cola (Redis)

    U->>C: QR (/c/ZBID) o buscador → ficha
    U->>C: «Lo he encontrado»
    alt ya lo tiene
        C-->>U: vuelve a su ficha
    else cualquier otro estado
        C-->>U: formulario de captura
        opt dónde: ciudad o pueblo
            U->>C: GET /places/cities?q=…
            C->>N: búsqueda (solo poblaciones, caché 7 días)
            N-->>U: Girona, Barcelona…
        end
        U->>C: comentario + dónde + «¿Qué haces con él?»
        C->>A: capture(user, book, datos)
        activate A
        A->>DB: BEGIN · SELECT … FOR UPDATE
        A->>DB: INSERT journal_entries (caught, sitio opcional)
        alt me lo quedo
            A->>DB: UPDATE books (on_shelf, poseedor = yo)
        else ya lo he dejado
            A->>DB: INSERT journal_entries (released, punto exacto)
            A->>DB: UPDATE books (released, sin poseedor)
        end
        A->>Q: BookCaught a quien lo registró, lo liberó o lo tenía (tras el COMMIT)
        A->>DB: COMMIT
        deactivate A
        Q-->>Q: email: dónde y el comentario, nunca quién
        C-->>U: «Libro capturado» (matasellos y su viaje)
    end
```

## Casos típicos relatados

### 1. La captura habitual
Marcos ve un libro con una etiqueta de zBooks en el metro. En casa entra en la web e introduce el ZBID (pasos 1–4). Aparecen la ficha y el diario: el libro viene de Lucía y ya ha pasado por dos lectores (pasos 7–8). Pulsa «Lo he encontrado», indica «metro, línea 3» y escribe un comentario (paso 9). La acción `CatchBook` guarda la entrada de diario y cambia el poseedor en una sola transacción (pasos 12–16). Marcos ve «¡Capturado!» al instante. Unos segundos después, en segundo plano, Lucía y los lectores anteriores reciben un email (paso 18); Marcos suma +2 puntos y Lucía +5 (paso 19).

### 2. El ZBID mal tecleado
Elena escribe el ZBID con un dígito cambiado. La búsqueda no encuentra nada y la web le muestra «ZBID no encontrado» (pasos 5–6). Lo intenta varias veces más. Al quinto fallo en un minuto, el `RateLimiter` responde que no quedan intentos (pasos 2–3) y le pide esperar. Así nadie puede probar códigos al azar para «cazar» libros ajenos.

### 3. Capturar dos veces el mismo libro
Marcos, ya con el libro en su estantería, vuelve a introducir el ZBID por error. La `BookPolicy` detecta que ya es el poseedor y deniega la captura (pasos 10–11). La web le muestra el libro con el botón «Liberar» en lugar de «Lo he encontrado». No se duplica la entrada de diario ni los puntos.

## Variante: API móvil

`POST /api/v1/books/{zbid}/catches` sigue el mismo camino desde el paso de autorización: el *FormRequest* sustituye al formulario Livewire, el controlador llama a la **misma** `CatchBook` y responde `201` con la entrada de diario como *API Resource*.

## Variante: sin cuenta (#131)

Igual, con estas diferencias:
- Antes de la Action, en la capa HTTP (`CaptureBookRequest`, después de validar), `GuestCaptureGuard`: campo trampa, tiempo mínimo de 3 s entre abrir y enviar, y como mucho 3 capturas de invitados por libro y hora (además del límite por IP de la ruta).
- La entrada se guarda sin `user_id` y con `by_guest = true`: sale como «un invitado». Una cuenta borrada también deja `user_id` vacío, pero sigue siendo «un usuario».
- Si se lo queda, el libro pasa a `caught`, sin poseedor. Si ya lo ha dejado, `released` con su punto.
- La confirmación invita a crear una cuenta. El email para reclamar la captura (#132) lo envía `CaptureBook` si un invitado se lo queda y deja su email (#195): el token se guarda en la transacción y el email sale en cola cuando termina bien.

## Puntos clave

- **Transacción:** diario y estado del libro se actualizan juntos o no se actualizan.
- **Lo lento va a la cola:** emails, puntos e insignias no retrasan la respuesta al usuario.
- **Rate limiting** antes de consultar la BD para dificultar que se adivinen ZBIDs.
