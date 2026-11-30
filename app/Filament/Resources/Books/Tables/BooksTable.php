<?php

namespace App\Filament\Resources\Books\Tables;

use App\Enums\BookStatus;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class BooksTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('zbid')->label('zBID')->searchable(),
                TextColumn::make('work.title')->label(__('Title'))->searchable()->limit(40),
                TextColumn::make('work.author')->label(__('Author'))->searchable()->limit(30),
                TextColumn::make('status')->label(__('Status'))->badge()
                    ->formatStateUsing(fn (BookStatus $state) => $state->publicLabel()),
                TextColumn::make('created_at')->label(__('Registered on'))->date()->sortable(),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('status')->label(__('Status'))->options(
                    collect(BookStatus::cases())->mapWithKeys(fn (BookStatus $s) => [$s->value => $s->publicLabel()])->all(),
                ),
            ])
            ->recordActions([ViewAction::make()]);
    }
}
