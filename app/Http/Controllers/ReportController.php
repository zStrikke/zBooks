<?php

namespace App\Http\Controllers;

use App\Actions\Moderation\ReportContent;
use App\Actions\Moderation\WithdrawReport;
use App\Http\BackToPage;
use App\Http\Requests\Moderation\ReportRequest;
use App\Http\Requests\Moderation\StoreReportRequest;
use App\Models\Contracts\Reportable;
use App\Models\User;
use App\View\Components\Notice;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * Reportar un contenido y retirar el reporte (#223, ADR-0021), desde la ficha por
 * ZBID o la pública. Vuelve a la ficha de donde venía, al contenido reportado.
 */
class ReportController extends Controller
{
    public function store(StoreReportRequest $request, ReportContent $reporter): RedirectResponse
    {
        $content = $request->content();
        $reporter->report($this->user($request), $content, $request->reason());

        return $this->back($content, __('Thanks: a moderator will review it if more people report it.'));
    }

    public function destroy(ReportRequest $request, WithdrawReport $withdrawer): RedirectResponse
    {
        $content = $request->content();
        $withdrawer->withdraw($this->user($request), $content);

        return $this->back($content, __('Report withdrawn.'));
    }

    /** A la ficha de donde venía (si es de zBooks), en el contenido; el aviso sale junto a él */
    private function back(Model&Reportable $content, string $notice): RedirectResponse
    {
        $anchor = $content->reportRouteType().'-'.$content->getKey();

        return redirect(BackToPage::url($content->reportedBook(), $anchor))->with(Notice::at($anchor, $notice));
    }

    private function user(ReportRequest $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
