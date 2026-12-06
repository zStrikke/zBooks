<?php

namespace App\Http\Requests\Moderation;

use App\Http\BackToPage;
use App\Models\Book;
use App\Models\Contracts\Reportable;
use App\Models\JournalEntry;
use App\Models\Review;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reportar o retirar el reporte de un contenido (#223). La URL lo nombra por su tipo
 * y su id; la nota, por el public_id del libro, nunca por el ZBID (ADR-0022). Un
 * contenido que no existe, o un comentario o una nota vacíos, dan 404.
 */
class ReportRequest extends FormRequest
{
    private (Model&Reportable)|null $reportable = null;

    public function authorize(): bool
    {
        // Busca el contenido antes de validar: si no existe, 404
        $this->content();

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [];
    }

    /** Si el motivo no vale, a la misma ficha, en el contenido; nunca a otro sitio (#339) */
    protected function getRedirectUrl(): string
    {
        $content = $this->content();

        return BackToPage::url($content->reportedBook(), $content->reportRouteType().'-'.$content->getKey());
    }

    public function content(): Model&Reportable
    {
        return $this->reportable ??= $this->find((string) $this->route('type'), (string) $this->route('id'));
    }

    private function find(string $type, string $id): Model&Reportable
    {
        // Una reseña o un comentario, solo por su id numérico: un ULID convertido a número sería otro
        abort_if($type !== 'note' && ! ctype_digit($id), 404);

        return match ($type) {
            'review' => Review::query()->findOrFail((int) $id),
            // Con algo que reportar: su texto o su foto (#217)
            'entry' => JournalEntry::query()->where(fn ($q) => $q->whereNotNull('body')->orWhereNotNull('photo'))->findOrFail((int) $id),
            default => Book::query()->where('public_id', $id)->whereNotNull('note')->firstOrFail(),
        };
    }
}
