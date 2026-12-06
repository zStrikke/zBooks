<?php

namespace App\Http\Controllers;

use App\Actions\Moderation\ReportBookDetails;
use App\Http\Requests\Moderation\StoreDetailsReportRequest;
use App\Models\User;
use App\View\Components\Notice;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\RedirectResponse;

/**
 * Reportar un error en los datos de un libro (#291, H2), desde la ficha por ZBID o la
 * pública. Vuelve a la ficha de donde venía, a «Datos del libro».
 */
class DetailsReportController extends Controller
{
    public function store(StoreDetailsReportRequest $request, #[CurrentUser] User $user, ReportBookDetails $reporter): RedirectResponse
    {
        $book = $request->book();
        $reporter->report($user, $book, $request->body());
        $anchor = 'details-'.$book->id;

        return redirect($request->backTo())->with(Notice::at($anchor, __('Thanks: a moderator will review it.')));
    }
}
