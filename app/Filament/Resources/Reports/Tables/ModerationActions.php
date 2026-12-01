<?php

namespace App\Filament\Resources\Reports\Tables;

use App\Actions\Moderation\DismissReports;
use App\Actions\Moderation\HideContent;
use App\Actions\Moderation\RestoreContent;
use App\Models\Contracts\Reportable;
use App\Models\Report;
use App\Models\User;
use Closure;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Model;

/**
 * Ocultar, restaurar y descartar (#223, decisiones del PO): en la lista y en el detalle,
 * cada una solo cuando tiene sentido. Actúan sobre el contenido de la fila.
 */
class ModerationActions
{
    /**
     * @return list<Action>
     */
    public static function all(): array
    {
        return [self::hide(), self::restore(), self::dismiss()];
    }

    /** El contenido reportado, si aún existe sin borrar: lo borrado ya no se oculta ni se restaura */
    public static function content(Report $report): (Model&Reportable)|null
    {
        $content = $report->content();

        return $content !== null && ! self::isDeleted($content) ? $content : null;
    }

    /** Ocultar a mano; si ya estaba oculto por reportes, «Mantener oculto» lo confirma */
    private static function hide(): Action
    {
        return Action::make('hide')->icon(Heroicon::OutlinedEyeSlash)->color('danger')
            ->label(fn (Report $record) => self::content($record)?->isHidden() ? __('Keep hidden') : __('Hide'))
            ->requiresConfirmation()->modalDescription(__('It will show «hidden by a moderator» and its reports will be closed. If it was visible, the author will be told.'))
            ->visible(fn (Report $record) => self::content($record)?->hiddenByModerator() === false)
            ->action(self::onContent(fn (Model&Reportable $content) => app(HideContent::class)->hide(self::moderator(), $content), __('Hidden.')));
    }

    private static function restore(): Action
    {
        return Action::make('restore')->label(__('Restore'))->icon(Heroicon::OutlinedEye)->color('success')
            ->requiresConfirmation()->modalDescription(__('It will be visible again, its reports will be closed and it will not be hidden automatically any more.'))
            ->visible(fn (Report $record) => self::content($record)?->isHidden() === true)
            ->action(self::onContent(fn (Model&Reportable $content) => app(RestoreContent::class)->restore(self::moderator(), $content), __('Restored.')));
    }

    /** Para lo que se ve con reportes pendientes, y para lo borrado, que si no se quedaría pendiente */
    private static function dismiss(): Action
    {
        return Action::make('dismiss')->label(__('Dismiss'))->icon(Heroicon::OutlinedCheck)->color('gray')
            ->requiresConfirmation()->modalDescription(__('Its reports will stop counting and the content will not change. New reports will count again.'))
            ->visible(fn (Report $record) => (int) $record->getAttribute('active_reports') > 0
                && (self::content($record)?->isHidden() === false || ($record->content() !== null && self::isDeleted($record->content()))))
            ->action(self::onContent(fn (Model&Reportable $content) => app(DismissReports::class)->dismiss(self::moderator(), $content), __('Reports dismissed.'), withDeleted: true));
    }

    /**
     * La acción sobre el contenido de la fila; si ya no está (se borró mientras tanto), lo dice en vez de fallar
     *
     * @param  Closure(Model&Reportable): void  $run
     */
    private static function onContent(Closure $run, string $done, bool $withDeleted = false): Closure
    {
        return function (Report $record, Action $action) use ($run, $done, $withDeleted): void {
            $content = $withDeleted ? $record->content() : self::content($record);
            if ($content === null) {
                Notification::make()->warning()->title(__('This content no longer exists.'))->send();
                $action->halt();
            }

            $run($content);
            Notification::make()->success()->title($done)->send();
        };
    }

    private static function isDeleted(Model $content): bool
    {
        return method_exists($content, 'trashed') && $content->trashed();
    }

    private static function moderator(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);

        return $user;
    }
}
