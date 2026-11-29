<?php

namespace App\Http\Requests\Account;

use App\Actions\Users\UpdateProfile;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Perfil de Mi cuenta (#17): bio y avatar. Sus errores van a su propia bolsa.
 */
class UpdateProfileRequest extends FormRequest
{
    /** @var string */
    protected $errorBag = 'updateProfile';

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'bio' => ['nullable', 'string', 'max:'.UpdateProfile::BIO_MAX],
            // Tope de dimensiones: una foto enorme agotaría la memoria al descomprimirla
            'avatar' => [
                'nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048',
                'dimensions:max_width=6000,max_height=6000',
            ],
        ];
    }
}
