<?php

namespace App\Models\Contracts;

use App\Models\Book;
use App\Models\Report;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/**
 * Un contenido que se puede reportar (#223, ADR-0021): una reseña, un comentario
 * del diario o la nota de un libro. Lo común está en Concerns\HasReports.
 */
interface Reportable
{
    /**
     * @return MorphMany<Report, covariant Model>
     */
    public function reports(): MorphMany;

    /** Cómo se nombra en la URL de reportar: el id, o el public_id del libro (nunca el ZBID) */
    public function reportRouteKey(): int|string;

    /** El tipo en la URL de reportar: review, entry o note */
    public function reportRouteType(): string;

    /** Quién lo escribió, para no reportar lo propio y avisarle; null si fue un invitado */
    public function reportAuthorId(): ?int;

    /** El texto reportado, para el panel: el de la reseña, el comentario o la nota */
    public function reportedText(): ?string;

    /** El ejemplar donde se ve, para el aviso al autor */
    public function reportedBook(): Book;

    public function isHidden(): bool;

    /** Lo restauró un moderador: ya no se oculta solo (ADR-0021) */
    public function wasRestored(): bool;

    /** Ocultarlo: sin moderador, por acumulación de reportes */
    public function hide(?User $moderator = null): void;

    /** Oculto a mano por un moderador (panel), no por reportes */
    public function hiddenByModerator(): bool;

    /** Un moderador lo vuelve a enseñar: ya no se oculta solo (ADR-0021) */
    public function unhide(): void;

    /** Un moderador cierra sus reportes pendientes: dejan de contar */
    public function resolveReports(): void;
}
