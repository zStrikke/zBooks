<?php

namespace App\Filament\Resources\Reports\Schemas;

use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Reports\Tables\ModerationActions;
use App\Filament\Resources\Reports\Tables\ReportsTable;
use App\Models\JournalEntry;
use App\Models\Report;
use App\Models\Review;
use App\Models\User;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

/** Un contenido reportado en el panel (#223): qué dice, de quién es y todos sus reportes */
class ReportInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components([self::content(), self::reports()]);
    }

    private static function content(): Section
    {
        return Section::make(__('Reported content'))->columns(2)->schema([
            TextEntry::make('reportable_type')->label(__('Type'))->formatStateUsing(fn (string $state) => ReportsTable::typeLabel($state)),
            TextEntry::make('status')->label(__('Status'))->badge()->state(fn (Report $record) => ReportsTable::status($record)),
            TextEntry::make('text')->label(__('Content'))->columnSpanFull()
                ->state(fn (Report $record) => $record->content()?->reportedText() ?? '—'),
            ImageEntry::make('photo')->label(__('Photo'))->columnSpanFull()->imageHeight(240)
                ->state(fn (Report $record) => self::photoUrl($record))
                ->visible(fn (Report $record) => self::photoUrl($record) !== null),
            TextEntry::make('author')->label(__('Author'))->state(fn (Report $record) => self::author($record)),
            TextEntry::make('book')->label(__('Book'))
                ->state(fn (Report $record) => $record->content()?->reportedBook()->work->title)
                ->url(fn (Report $record) => self::bookUrl($record)),
        ]);
    }

    private static function reports(): Section
    {
        return Section::make(__('Reports'))->schema([
            RepeatableEntry::make('all_reports')->hiddenLabel()->columns(4)
                ->state(fn (Report $record) => self::allReports($record))
                ->schema([
                    TextEntry::make('reporter')->label(__('Reported by')),
                    TextEntry::make('reason')->label(__('Reason')),
                    TextEntry::make('date')->label(__('Date')),
                    TextEntry::make('state')->label(__('Status'))->badge(),
                ]),
        ]);
    }

    /** A la ficha del libro en el panel; si se borró, el panel no la tiene y no hay enlace */
    private static function bookUrl(Report $report): ?string
    {
        $book = $report->content()?->reportedBook();

        return $book !== null && ! $book->trashed() ? BookResource::getUrl('view', ['record' => $book]) : null;
    }

    /** La foto de una reseña (#226) o de una entrada del diario (#217): el moderador la ve aunque esté oculta */
    private static function photoUrl(Report $report): ?string
    {
        $content = ModerationActions::content($report);

        return match (true) {
            $content instanceof Review && $content->photo !== null => route('reviews.photo', $content),
            $content instanceof JournalEntry && $content->photo !== null => route('entries.photo', $content),
            default => null,
        };
    }

    private static function author(Report $report): string
    {
        $content = ModerationActions::content($report) ?? $report->content();
        $author = User::find($content?->reportAuthorId());

        return $author !== null ? $author->username : __('A guest or a deleted account');
    }

    /**
     * Todos los reportes de ese contenido, del más reciente al más antiguo
     *
     * @return list<array{reporter: string, reason: string, date: string, state: string}>
     */
    private static function allReports(Report $report): array
    {
        return Report::query()->with('user')
            ->where('reportable_type', $report->reportable_type)->where('reportable_id', $report->reportable_id)
            ->latest('id')->get()
            ->map(fn (Report $r) => [
                'reporter' => $r->user !== null ? $r->user->username : __('Deleted account'),
                'reason' => $r->reason->label(),
                'date' => $r->created_at?->translatedFormat('j M Y, H:i') ?? '—',
                'state' => match (true) {
                    $r->withdrawn_at !== null => __('Withdrawn'),
                    $r->resolved_at !== null => __('Closed'),
                    default => __('Pending'),
                },
            ])->values()->all();
    }
}
