<?php

namespace App\Filament\Resources\Reports\Pages;

use App\Filament\Resources\Reports\ReportResource;
use App\Filament\Resources\Reports\Tables\ModerationActions;
use Filament\Resources\Pages\ViewRecord;

/** Un contenido reportado: su texto, su estado y todos sus reportes, con las mismas acciones */
class ViewReport extends ViewRecord
{
    protected static string $resource = ReportResource::class;

    public function getTitle(): string
    {
        return __('Reported content');
    }

    protected function getHeaderActions(): array
    {
        return ModerationActions::all();
    }
}
