<?php

namespace App\Livewire;

use App\Actions\Likes\ToggleLike;
use App\Models\JournalEntry;
use App\Models\Review;
use App\Models\User;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Locked;
use Livewire\Component;

/**
 * El botón «Me ha servido» (reseñas) o 👍 (comentarios del diario) (#271): cambia sin
 * recargar. Quien no puede marcarlo (su autor, sin sesión o sin verificar) solo ve el
 * número. Nunca dice quién. El número y el estado iniciales llegan ya contados.
 */
class LikeButton extends Component
{
    // Good for learning: las propiedades públicas de Livewire viajan al navegador y vuelven
    // con cada petición. #[Locked] impide que el cliente las cambie: sin él, alguien podría
    // cambiar el contenido o el contador desde las herramientas del navegador.
    #[Locked]
    public Review|JournalEntry $content;

    #[Locked]
    public int $count = 0;

    #[Locked]
    public bool $liked = false;

    public function mount(Review|JournalEntry $content, int $count, bool $liked): void
    {
        $this->content = $content;
        $this->count = $count;
        $this->liked = $liked;
    }

    /** Pide lo contrario de lo que enseña el botón; como mucho 30 veces por minuto y persona */
    public function toggle(ToggleLike $toggler): void
    {
        $user = auth()->user();
        abort_unless($user instanceof User, 403);
        // Why this way: hit() suma y devuelve el total en un paso (#320). Con tooManyAttempts()
        // y después hit(), dos clics a la vez leían el mismo total y pasaban los dos.
        abort_if(RateLimiter::hit('like:'.$user->id) > 30, 429);

        try {
            $this->liked = $toggler->set($user, $this->content, ! $this->liked);
        } catch (AuthorizationException) {
            abort(403);
        }
        $this->count = $this->content->likes()->count();
    }

    public function render(): View
    {
        $user = auth()->user();

        return view('livewire.like-button', [
            'canLike' => $user instanceof User && $user->hasVerifiedEmail() && $this->content->likeAuthorId() !== $user->id && $this->content->isLikeable(),
            'isReview' => $this->content instanceof Review,
        ]);
    }
}
