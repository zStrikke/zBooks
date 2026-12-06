<?php

namespace App\Http\Requests\Moderation;

use App\Http\BackToPage;
use App\Models\Book;
use App\Models\DetailsReport;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Reportar un error en los datos (#291, H2): el libro va por su public_id, nunca por el
 * ZBID, porque también se reporta desde la ficha pública (ADR-0022). Si no existe, 404.
 */
class StoreDetailsReportRequest extends FormRequest
{
    private ?Book $book = null;

    public function authorize(): bool
    {
        // Busca el libro antes de validar: si no existe, 404
        $this->book();

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return ['details' => ['required', 'string', 'max:'.DetailsReport::BODY_MAX]];
    }

    public function book(): Book
    {
        return $this->book ??= Book::query()->where('public_id', (string) $this->route('publicId'))->firstOrFail();
    }

    /** A la ficha de donde venía, en «Datos del libro», también si el texto no vale */
    public function backTo(): string
    {
        return BackToPage::url($this->book(), 'details-'.$this->book()->id);
    }

    protected function getRedirectUrl(): string
    {
        return $this->backTo();
    }

    public function body(): string
    {
        return (string) $this->validated('details');
    }
}
