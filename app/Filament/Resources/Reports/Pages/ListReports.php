<?php

namespace App\Filament\Resources\Reports\Pages;

use App\Filament\Resources\Reports\ReportResource;
use Filament\Resources\Pages\ListRecords;
use Illuminate\Database\Eloquent\Model;

class ListReports extends ListRecords
{
    protected static string $resource = ReportResource::class;

    /**
     * Una acción sobre una fila cuyo contenido ha recibido un reporte nuevo (ya no es la más
     * reciente) sigue encontrando su reporte
     *
     * @return Model|array<string, mixed>|null
     */
    protected function resolveTableRecord(?string $key): Model|array|null
    {
        return $key === null ? null : ReportResource::getRecordRouteBindingEloquentQuery()->find($key);
    }
}
