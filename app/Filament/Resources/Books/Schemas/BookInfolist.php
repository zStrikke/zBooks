<?php

namespace App\Filament\Resources\Books\Schemas;

use App\Enums\BookCondition;
use App\Enums\BookStatus;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/**
 * Detalle de un libro en el panel (#220), en lectura.
 */
class BookInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Book'))->columns(2)->schema([
                    TextEntry::make('zbid')->label('zBID')->copyable(),
                    TextEntry::make('work.title')->label(__('Title')),
                    TextEntry::make('work.author')->label(__('Author')),
                    TextEntry::make('work.isbn')->label('ISBN')->placeholder('—'),
                    TextEntry::make('status')->label(__('Status'))->badge()
                        ->formatStateUsing(fn (BookStatus $state) => $state->publicLabel()),
                    TextEntry::make('condition')->label(__('Condition'))
                        ->formatStateUsing(fn (BookCondition $state) => $state->label()),
                    TextEntry::make('registeredBy.username')->label(__('Registered by'))->placeholder('—'),
                    TextEntry::make('holder.username')->label(__('Holder'))->placeholder('—'),
                    TextEntry::make('note')->label(__('Note'))->placeholder('—')->columnSpanFull(),
                    TextEntry::make('created_at')->label(__('Registered on'))->date(),
                ]),
            ]);
    }
}
