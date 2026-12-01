<?php

namespace App\Filament\Resources\Reports\Tables;

use App\Models\Report;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** La lista de contenidos reportados (#223): uno por fila, el último reportado arriba */
class ReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns(self::columns())
            ->defaultSort('created_at', 'desc')
            ->filters([self::pendingFilter()])
            ->recordActions([ViewAction::make(), ...ModerationActions::all()]);
    }

    /**
     * @return list<TextColumn>
     */
    private static function columns(): array
    {
        return [
            TextColumn::make('reportable_type')->label(__('Type'))->badge()
                ->formatStateUsing(fn (string $state) => self::typeLabel($state)),
            TextColumn::make('text')->label(__('Content'))->limit(60)->wrap()
                ->state(fn (Report $record) => $record->content()?->reportedText() ?? '—'),
            TextColumn::make('status')->label(__('Status'))->badge()
                ->state(fn (Report $record) => self::status($record)),
            TextColumn::make('active_reports')->label(__('Pending reports'))->numeric(),
            TextColumn::make('created_at')->label(__('Last report'))->since()->sortable(),
        ];
    }

    private static function pendingFilter(): Filter
    {
        return Filter::make('pending')->label(__('With pending reports'))
            ->query(fn (Builder $query) => $query->whereExists(fn ($same) => $same->from('reports as pending')
                ->whereColumn('pending.reportable_type', 'reports.reportable_type')
                ->whereColumn('pending.reportable_id', 'reports.reportable_id')
                ->whereNull('pending.withdrawn_at')->whereNull('pending.resolved_at')));
    }

    public static function typeLabel(string $type): string
    {
        return match ($type) {
            'review' => __('Review'),
            'journal_entry' => __('Journal comment'),
            default => __('Book note'),
        };
    }

    /** Borrado, oculto (por reportes o por un moderador), restaurado o visible */
    public static function status(Report $report): string
    {
        $content = ModerationActions::content($report);

        return match (true) {
            $content === null => __('Deleted'),
            $content->hiddenByModerator() => __('Hidden by a moderator'),
            $content->isHidden() => __('Hidden by reports'),
            $content->wasRestored() => __('Restored'),
            default => __('Visible'),
        };
    }
}
