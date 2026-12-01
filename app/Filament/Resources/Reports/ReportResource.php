<?php

namespace App\Filament\Resources\Reports;

use App\Filament\Concerns\HasNumericRecordKey;
use App\Filament\Resources\Reports\Pages\ListReports;
use App\Filament\Resources\Reports\Pages\ViewReport;
use App\Filament\Resources\Reports\Schemas\ReportInfolist;
use App\Filament\Resources\Reports\Tables\ReportsTable;
use App\Models\Report;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Reportes en el panel (#223, PR 2; ADR-0021): una fila por contenido reportado, que es
 * su reporte más reciente, con cuántos cuentan. Ocultar, restaurar y descartar actúan
 * sobre el contenido. Quién reporta solo lo ven los moderadores.
 */
class ReportResource extends Resource
{
    use HasNumericRecordKey;

    protected static ?string $model = Report::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedFlag;

    public static function getModelLabel(): string
    {
        return __('report');
    }

    public static function getPluralModelLabel(): string
    {
        return __('reports');
    }

    /**
     * @return Builder<Report>
     */
    public static function getEloquentQuery(): Builder
    {
        return self::getRecordRouteBindingEloquentQuery()
            ->whereIn('id', Report::query()->selectRaw('max(id)')->groupBy('reportable_type', 'reportable_id'));
    }

    /**
     * Para abrir o actuar sobre una fila, cualquier reporte del contenido: si llega uno nuevo
     * mientras tanto, la fila cambia de clave, pero la que estaba abierta sigue valiendo
     *
     * @return Builder<Report>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return Report::query()->addSelect(['active_reports' => self::activeReportsOfSameContent()])->with('reportable');
    }

    /** Cuántos contenidos tienen reportes pendientes */
    public static function getNavigationBadge(): ?string
    {
        $contents = Report::query()->active()->select('reportable_type', 'reportable_id')->distinct();
        $pending = DB::query()->fromSub($contents, 'pending')->count();

        return $pending > 0 ? (string) $pending : null;
    }

    public static function infolist(Schema $schema): Schema
    {
        return ReportInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ReportsTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListReports::route('/'),
            'view' => ViewReport::route('/{record}'),
        ];
    }

    /**
     * Los reportes que cuentan del mismo contenido que la fila
     *
     * @return Builder<Report>
     */
    private static function activeReportsOfSameContent(): Builder
    {
        return Report::query()->from('reports as same')->selectRaw('count(*)')
            ->whereColumn('same.reportable_type', 'reports.reportable_type')
            ->whereColumn('same.reportable_id', 'reports.reportable_id')
            ->whereNull('same.withdrawn_at')->whereNull('same.resolved_at');
    }
}
