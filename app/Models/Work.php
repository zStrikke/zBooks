<?php

namespace App\Models;

use Database\Factories\WorkFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Obra: el libro como título (#108). Varios ejemplares pueden compartirla si
 * tienen el mismo ISBN.
 *
 * @property string|null $isbn ISBN-13 sin guiones
 * @property string $title
 * @property string $author
 * @property string|null $language Código ISO 639-1 (uno de LANGUAGES)
 * @property string|null $cover_url
 */
class Work extends Model
{
    /** @use HasFactory<WorkFactory> */
    use HasFactory;

    use SoftDeletes;

    /** Idiomas que se pueden elegir al registrar un libro; null es «otro» */
    public const LANGUAGES = ['es', 'ca', 'eu', 'gl', 'en', 'fr', 'pt', 'it', 'de'];

    protected $guarded = ['id'];

    /**
     * Nombre del idioma en el idioma de la web.
     *
     * @return array<string, string>
     */
    public static function languageNames(): array
    {
        return [
            'es' => __('Spanish'),
            'ca' => __('Catalan'),
            'eu' => __('Basque'),
            'gl' => __('Galician'),
            'en' => __('English'),
            'fr' => __('French'),
            'pt' => __('Portuguese'),
            'it' => __('Italian'),
            'de' => __('German'),
        ];
    }

    public function languageName(): ?string
    {
        return $this->language ? (self::languageNames()[$this->language] ?? null) : null;
    }

    /**
     * @return HasMany<Book, $this>
     */
    public function books(): HasMany
    {
        return $this->hasMany(Book::class);
    }
}
