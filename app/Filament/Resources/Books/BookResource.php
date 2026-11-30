<?php

namespace App\Filament\Resources\Books;

use App\Filament\Concerns\HasNumericRecordKey;
use App\Filament\Resources\Books\Pages\ListBooks;
use App\Filament\Resources\Books\Pages\ViewBook;
use App\Filament\Resources\Books\Schemas\BookInfolist;
use App\Filament\Resources\Books\Tables\BooksTable;
use App\Models\Book;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;

/**
 * Libros en el panel (#220): solo lectura, sin ocultar ni editar. El contenido
 * se modera con los reportes (#223).
 */
class BookResource extends Resource
{
    use HasNumericRecordKey;

    protected static ?string $model = Book::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBookOpen;

    protected static ?string $recordTitleAttribute = 'zbid';

    public static function getModelLabel(): string
    {
        return __('book');
    }

    public static function getPluralModelLabel(): string
    {
        return __('books');
    }

    public static function infolist(Schema $schema): Schema
    {
        return BookInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return BooksTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListBooks::route('/'),
            'view' => ViewBook::route('/{record}'),
        ];
    }
}
