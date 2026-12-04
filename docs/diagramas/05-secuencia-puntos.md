# 05 · Secuencia: otorgar puntos e insignias

Se dispara con cualquier evento de dominio que puntúa (`BookRegistered`, `BookReleased`, `BookCaught`, `CaptureClaimed`, `ReviewPublished`, `ReviewRemoved`, `ReviewRestored`). La Action lo lanza después de su transacción y termina; lo demás va en la cola (ADR-0023). Ejemplo con `BookCaught`.

```mermaid
sequenceDiagram
    autonumber
    participant AC as CaptureBook<br/>(Action)
    participant Q as Cola<br/>(Redis, contenedor queue)
    participant AP as AwardPoints<br/>(Listener)
    participant R as Reglas<br/>(config/)
    participant DB as PostgreSQL
    participant CB as CheckBadges<br/>(Listener)
    participant N as notifications

    AC->>Q: BookCaught(entry) tras el commit
    Q->>AP: handle()
    AP->>R: reglas para "book_caught"
    R-->>AP: quien captura +2 (1/ejemplar), quien lo registró +5
    alt captura de un invitado
        AP-->>AP: nada hasta CaptureClaimed
    else captura de un miembro
        loop por cada beneficiario
            AP->>DB: INSERT point_transactions (idempotency_key única)
            alt la clave ya existe (reintento o ya puntuado)
                AP-->>AP: se omite
            else nueva
                AP->>DB: UPDATE users.points_total
                opt sube de nivel (RaiseLevel)
                    AP->>DB: UPDATE users.level
                    AP->>N: «Ahora eres Liberador»
                end
            end
        end
    end

    Note over Q,CB: el mismo BookCaught, en otro trabajo de la cola
    Q->>CB: handle()
    CB->>DB: evaluar insignias (diario, km, reseñas, zona)
    opt insignia nueva
        CB->>DB: INSERT user_badges
        CB->>N: «Has conseguido Trotamundos»
    end
```

## Casos típicos relatados

### 1. Una captura que da insignia
Marcos captura en Lisboa un libro de Lucía. `CaptureBook` guarda la entrada del diario y, tras el commit, lanza `BookCaught` (paso 1). En la cola, las reglas devuelven dos beneficiarios (pasos 2–4). Marcos no había capturado nunca ese ejemplar: +2. Lucía recibe +5, porque los puntos importantes van a quien hizo circular el libro. En otro trabajo de la cola, `CheckBadges` comprueba las insignias con el mismo evento: con Lisboa, el libro de Lucía pasa de 1.000 km y gana **Trotamundos**. El aviso le sale la próxima vez que carga una página.

### 2. El worker se cae a mitad
El worker guarda la transacción de Marcos y, justo antes de terminar, se reinicia el contenedor. La cola reintenta el trabajo desde el principio. Al insertar de nuevo los puntos de Marcos, la `idempotency_key` (`book_caught:{book}:{user}`) ya existe y se omite. Los de Lucía, que no llegaron a guardarse, se guardan ahora. Cada uno tiene sus puntos una sola vez.

### 3. Una captura de invitado
Un invitado captura otro libro de Lucía. No hay puntos para nadie ni cuenta como lector. Semanas después crea su cuenta y reclama la captura: `ClaimCapture` lanza `CaptureClaimed`, y entonces él recibe +2 y Lucía +5.

### 4. Una reseña borrada
Marcos reseña el libro (+2) y luego la borra. `ReviewRemoved` añade una transacción de −2 (`review_removed:{review}:1`). Nada se edita: el libro de cuentas guarda las dos. Si en vez de borrarla la hubieran ocultado y un moderador la restaurase, `ReviewRestored` le devolvería los 2 (`review_restored:{review}:1`).

## Puntos clave

- **Idempotencia:** si el worker reintenta el trabajo, no se duplican puntos (clave única por acción + sujeto + usuario). La misma clave hace que liberar y capturar puntúen una sola vez por ejemplar.
- **Libro de cuentas inmutable:** nunca se edita una transacción; las correcciones son transacciones negativas.
- **Sin límites diarios:** el tope es de registro (3 libros al día, #265), no de puntos.
- **Sin rankings** en la v0.7.0 (#273).
- **El nivel** se sube en la misma transacción que los puntos (#268) y solo sube: se guarda el más alto alcanzado (`users.level`). El aviso sale al cargar la siguiente página y se borra al verlo.
