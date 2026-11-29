<?php

namespace App\Http\Requests\Account;

use App\Enums\ZoneSource;
use App\Models\UserZone;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Mi zona (#18): un punto con radio. Sus errores van a su propia bolsa.
 */
class UpdateZoneRequest extends FormRequest
{
    /** @var string */
    protected $errorBag = 'updateZone';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'radius_m' => [
                'required', 'integer', 'between:'.UserZone::MIN_RADIUS_M.','.UserZone::MAX_RADIUS_M,
                'multiple_of:'.UserZone::RADIUS_STEP_M,
            ],
            'source' => ['required', Rule::in([ZoneSource::Geolocation->value, ZoneSource::Map->value])],
        ];
    }
}
