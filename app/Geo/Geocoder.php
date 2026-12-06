<?php

namespace App\Geo;

/**
 * Buscador de direcciones (#328, ADR-0025): de un texto, los sitios que encajan, para
 * Mi zona, liberar y capturar. Quien lo usa pide el contrato; qué proveedor responde
 * (Nominatim, Photon…) lo decide `zbooks.geocoder` en AdapterServiceProvider.
 *
 * Good for learning: es un contrato (interfaz) y no una clase porque así se cambia de
 * proveedor sin tocar a quien lo usa, y en los tests se sustituye por uno falso con
 * app()->instance(Geocoder::class, …).
 */
interface Geocoder
{
    /**
     * Con $settlements, solo ciudades, pueblos y aldeas (capturar, #130): «name» es su
     * nombre corto («Girona») y «label», el completo para elegir entre iguales.
     *
     * @return list<array{name: string, label: string, latitude: float, longitude: float}>|null null si hay que esperar (un límite o un fallo del proveedor)
     */
    public function search(string $query, string $locale, bool $settlements = false): ?array;
}
