<?php

namespace App\Http\Controllers;

use App\Actions\Zones\SetHomeZone;
use App\Geo\Geocoder;
use App\Http\Controllers\Concerns\AnswersPlaceSearches;
use App\Http\Requests\Account\UpdateZoneRequest;
use App\Models\User;
use App\View\Components\Notice;
use Illuminate\Container\Attributes\CurrentUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Mi zona (#18): guardar o quitar la zona habitual y buscar direcciones.
 */
class ZoneController extends Controller
{
    use AnswersPlaceSearches;

    public function update(UpdateZoneRequest $request, #[CurrentUser] User $user, SetHomeZone $action): RedirectResponse
    {
        /** @var array{latitude: numeric, longitude: numeric, radius_m: numeric, source: string} $data */
        $data = $request->validated();
        $action->set($user, $data);

        return redirect(route('account').'#zone')->with(Notice::at('zone', __('Zone saved')));
    }

    /**
     * Interruptor de Mi zona (#99), desde el menú de usuario o desde Mi cuenta.
     * Vuelve a la página en la que estaba; sin zona, lleva a elegirla.
     */
    public function toggle(Request $request, #[CurrentUser] User $user, SetHomeZone $action): RedirectResponse
    {
        $active = $request->boolean('active');

        if (! $action->setActive($user, $active)) {
            return redirect(route('account').'#zone');
        }

        return back()->with(Notice::at('zone-toggle', $active ? __('Zone turned on') : __('Zone turned off')));
    }

    public function destroy(#[CurrentUser] User $user, SetHomeZone $action): RedirectResponse
    {
        $action->remove($user);

        return redirect(route('account').'#zone')->with(Notice::at('zone', __('Zone removed')));
    }

    public function search(Request $request, Geocoder $geocoder): JsonResponse
    {
        return $this->answerPlaceSearch($request, $geocoder);
    }
}
