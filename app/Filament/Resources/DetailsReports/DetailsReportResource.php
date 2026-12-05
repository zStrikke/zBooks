<?php

namespace App\Filament\Resources\DetailsReports;

use App\Filament\Concerns\HasNumericRecordKey;
use App\Filament\Resources\DetailsReports\Pages\ListDetailsReports;
use App\Filament\Resources\DetailsReports\Tables\DetailsReportsTable;
use App\Models\DetailsReport;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Errores en los datos de un libro en el panel (#291, H2): una fila por reporte, con el
 * libro, lo que está mal y quién lo dice. El moderador lo marca como revisado; corregir
 * los datos desde el panel llegará con #273.
 */
class DetailsReportResource extends Resource
{
    use HasNumericRecordKey;

    protected static ?string $model = DetailsReport::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPencilSquare;

    public static function getModelLabel(): string
    {
        return __('wrong details report');
    }

    public static function getPluralModelLabel(): string
    {
        return __('wrong details reports');
    }

    /** Cuántos esperan a un moderador */
    public static function getNavigationBadge(): ?string
    {
        $pending = DetailsReport::query()->pending()->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function table(Table $table): Table
    {
        return DetailsReportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return ['index' => ListDetailsReports::route('/')];
    }
}
