<?php

namespace App\Http\Controllers;

use App\Actions\Moderation\ReportContent;
use App\Actions\Moderation\WithdrawReport;
use App\Http\Requests\Moderation\ReportRequest;
use App\Http\Requests\Moderation\StoreReportRequest;
use App\Models\Contracts\Reportable;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;

/**
 * Reportar un contenido y retirar el reporte (#223, ADR-0021), desde la ficha por
 * ZBID o la pública. Vuelve a la ficha de donde venía, al contenido reportado.
 */
class ReportController extends Controller
{
    public const SENT = 'report-sent';

    public const WITHDRAWN = 'report-withdrawn';

    public function store(StoreReportRequest $request, ReportContent $reporter): RedirectResponse
    {
        $content = $request->content();
        $reporter->report($this->user($request), $content, $request->reason());

        return $this->back($content, self::SENT);
    }

    public function destroy(ReportRequest $request, WithdrawReport $withdrawer): RedirectResponse
    {
        $content = $request->content();
        $withdrawer->withdraw($this->user($request), $content);

        return $this->back($content, self::WITHDRAWN);
    }

    /** A la ficha de donde venía, en el contenido; el aviso sale junto a él */
    private function back(Model&Reportable $content, string $status): RedirectResponse
    {
        $anchor = $content->reportRouteType().'-'.$content->getKey();

        return redirect(url()->previous().'#'.$anchor)->with('report', [$status, $anchor]);
    }

    private function user(ReportRequest $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
