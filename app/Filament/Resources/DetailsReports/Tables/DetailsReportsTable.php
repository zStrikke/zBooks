<?php

namespace App\Filament\Resources\DetailsReports\Tables;

use App\Filament\Resources\Books\BookResource;
use App\Models\DetailsReport;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

/** Los errores reportados en los datos (#291, H2): los pendientes, el último reportado arriba */
class DetailsReportsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['book.work', 'user']))
            ->columns(self::columns())
            ->defaultSort('updated_at', 'desc')
            ->filters([Filter::make('pending')->label(__('Pending only'))->default()
                ->query(self::onlyPending(...))])
            ->recordActions([self::resolve()]);
    }

    /**
     * @return list<TextColumn>
     */
    private static function columns(): array
    {
        return [
            TextColumn::make('book.work.title')->label(__('Title'))->limit(40)->wrap()
                ->description(fn (DetailsReport $record) => trim($record->book->work->author.' · '.$record->book->work->languageName(), ' ·'))
                // Un libro borrado no tiene ficha en el panel
                ->url(fn (DetailsReport $record) => $record->book->trashed() ? null : BookResource::getUrl('view', ['record' => $record->book_id])),
            TextColumn::make('body')->label(__('What is wrong'))->wrap(),
            TextColumn::make('user.username')->label(__('Reported by'))->placeholder('—'),
            TextColumn::make('status')->label(__('Status'))->badge()
                ->state(fn (DetailsReport $record) => $record->resolved_at === null ? __('Pending') : __('Reviewed')),
            // Why this way: repetir un reporte lo actualiza (updated_at), no crea otro
            TextColumn::make('updated_at')->label(__('Last report'))->since()->sortable(),
        ];
    }

    /**
     * @param  Builder<DetailsReport>  $query
     */
    private static function onlyPending(Builder $query): void
    {
        $query->pending();
    }

    private static function resolve(): Action
    {
        return Action::make('resolve')->label(__('Mark as reviewed'))->icon(Heroicon::OutlinedCheck)->color('gray')
            ->visible(fn (DetailsReport $record) => $record->resolved_at === null)
            ->action(function (DetailsReport $record): void {
                $record->update(['resolved_at' => now()]);
                Notification::make()->title(__('Reviewed.'))->success()->send();
            });
    }
}
