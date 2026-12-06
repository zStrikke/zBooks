<?php

namespace App\Books;

/**
 * Datos de un libro por su ISBN (#111, #328, ADR-0025): título, autor, idioma y portada,
 * para rellenar el registro. Quien lo usa pide el contrato; qué proveedores responden,
 * y en qué orden, lo decide `zbooks.book_lookup` en AdapterServiceProvider.
 */
interface BookLookup
{
    /**
     * @return array{title: string, author: string, language: string|null, cover_url: string|null}|false|null
     *                                                                                                        datos si lo encuentra, false si no existe, null si no responde
     */
    public function lookup(string $isbn13): array|false|null;
}
