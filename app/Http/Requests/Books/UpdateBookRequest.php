<?php

namespace App\Http\Requests\Books;

use App\Actions\Books\UpdateBook;
use App\Models\Book;
use App\Models\User;
use App\View\Components\Notice;
use Illuminate\Contracts\Validation\Validator as ValidatorContract;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Support\Arr;
use Illuminate\Validation\Validator;

/**
 * Editar un libro (#110, #291, ADR-0024): solo se valida lo que quien edita puede
 * cambiar ahora (UpdateBook::editableFields); el resto, ni se valida ni se guarda.
 * El ISBN no se corrige nunca.
 */
class UpdateBookRequest extends BookRequest
{
    /**
     * A quien no puede ni corregir ni cambiar el estado, 404 como en el resto de la ficha.
     * Quien lo registró y envía la nota viene de «Corregir datos»: pasa, y si se le acabaron
     * los minutos, after() se lo dice en vez de un 404 que perdería lo escrito.
     */
    public function authorize(): bool
    {
        $user = $this->user();
        $book = $this->book();
        $fromCorrectForm = $book->registered_by === $user?->id && $this->has('note');
        abort_unless($user !== null && ($user->can('edit', $book) || $fromCorrectForm), 404);

        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return self::rulesFor($this->editableFields());
    }

    /**
     * @param  list<string>|null  $fields  null: todos (lo que se puede corregir en algún caso)
     * @return array<string, mixed>
     */
    public static function rulesFor(?array $fields = null): array
    {
        $rules = Arr::except(StoreBookRequest::bookRules(), ['isbn']);

        return $fields === null ? $rules : Arr::only($rules, $fields);
    }

    /**
     * La nota solo llega desde «Corregir datos». Si llega y ya no se puede cambiar, han
     * pasado los 5 minutos con el formulario abierto: se avisa en vez de guardar a medias.
     *
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->has('note') && ! in_array('note', $this->editableFields(), true)) {
                $validator->errors()->add('window', __('The :minutes minutes to correct its details have passed. You can still change its condition.', ['minutes' => Book::EDIT_MINUTES]));
            }
        }];
    }

    /**
     * Quien lo registró y ya no lo tiene no puede volver a la pantalla de editar (404):
     * el aviso de los minutos le llega en la ficha.
     */
    protected function failedValidation(ValidatorContract $validator): void
    {
        if ($this->editableFields() === []) {
            throw new HttpResponseException(to_route('books.show', $this->book()->code()->formatted())
                ->with(Notice::at('book', (string) $validator->errors()->first())));
        }

        parent::failedValidation($validator);
    }

    /** @return list<string> */
    private function editableFields(): array
    {
        $user = $this->user();

        return $user instanceof User ? UpdateBook::editableFields($user, $this->book()) : [];
    }
}
