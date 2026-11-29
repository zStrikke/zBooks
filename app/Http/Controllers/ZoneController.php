<?php

namespace App\Http\Controllers;

use App\Actions\Zones\SetHomeZone;
use App\Geo\Nominatim;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Mi zona (#18): guardar o quitar la zona habitual y buscar direcciones.
 */
class ZoneController extends Controller
{
    public const UPDATED = 'zone-updated';

    public const REMOVED = 'zone-removed';

    public const ACTIVATED = 'zone-activated';

    public const DEACTIVATED = 'zone-deactivated';

    public function update(Request $request, SetHomeZone $action): RedirectResponse
    {
        $action->set($this->user($request), $request->only(['latitude', 'longitude', 'radius_m', 'source']));

        return redirect(route('account').'#zone')->with('status', self::UPDATED);
    }

    /**
     * Interruptor de Mi zona (#99), desde el menú de usuario o desde Mi cuenta.
     * Vuelve a la página en la que estaba; sin zona, lleva a elegirla.
     */
    public function toggle(Request $request, SetHomeZone $action): RedirectResponse
    {
        $active = $request->boolean('active');

        if (! $action->setActive($this->user($request), $active)) {
            return redirect(route('account').'#zone');
        }

        return back()->with('status', $active ? self::ACTIVATED : self::DEACTIVATED);
    }

    public function destroy(Request $request, SetHomeZone $action): RedirectResponse
    {
        $action->remove($this->user($request));

        return redirect(route('account').'#zone')->with('status', self::REMOVED);
    }

    public function search(Request $request, Nominatim $nominatim): JsonResponse
    {
        $query = trim((string) $request->query('q', ''));

        if (mb_strlen($query) < 3) {
            return response()->json(['results' => []]);
        }

        $results = $nominatim->search($query, app()->getLocale());

        return $results === null
            ? response()->json(['message' => __('Too many searches. Try again in a moment.')], 429)
            : response()->json(['results' => $results]);
    }

    private function user(Request $request): User
    {
        $user = $request->user();
        abort_unless($user instanceof User, 401);

        return $user;
    }
}
