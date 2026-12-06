<?php

use App\Enums\BookStatus;
use App\Enums\Role;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\DetailsReports\Pages\ListDetailsReports;
use App\Models\Book;
use App\Models\DetailsReport;
use App\Models\User;
use App\Models\Work;
use Illuminate\Testing\TestResponse;
use Livewire\Livewire;

/*
| Reportar un error en los datos de un libro (#291, H2): título, autor o idioma, con un
| texto obligatorio. No oculta nada: es un aviso para el moderador, que lo ve en el panel.
| Con o sin ISBN (PO).
*/

beforeEach(function () {
    $this->registrant = User::factory()->create();
    $this->book = Book::factory()
        ->for(Work::factory()->state(['title' => 'Platero y yo', 'author' => 'Juan Ramon Jimenez']))
        ->create(['registered_by' => $this->registrant->id, 'current_holder_id' => null, 'status' => BookStatus::Released, 'note' => 'Edición de 1965.']);
    $this->public = route('books.public.show', $this->book->public_id);
});

function reportDetails(User $user, string $body = 'El autor lleva tildes: Juan Ramón Jiménez.'): TestResponse
{
    return test()->actingAs($user)->from(test()->public)
        ->post(route('reports.details.store', test()->book->public_id), ['details' => $body]);
}

it('un miembro verificado reporta el error con su texto y vuelve a la ficha con un aviso', function () {
    $reporter = User::factory()->create();

    reportDetails($reporter)->assertRedirect($this->public.'#details-'.$this->book->id);

    expect(DetailsReport::sole()->only(['book_id', 'user_id', 'body', 'resolved_at']))->toBe([
        'book_id' => $this->book->id, 'user_id' => $reporter->id, 'body' => 'El autor lleva tildes: Juan Ramón Jiménez.', 'resolved_at' => null,
    ]);
    $this->actingAs($reporter)->get($this->public)->assertSeeText('Lo has reportado');
});

it('sin texto, o con más de 500 caracteres, da error, vuelve al formulario y no se guarda', function (string $body) {
    reportDetails(User::factory()->create(), $body)
        ->assertSessionHasErrors('details')
        ->assertRedirect($this->public.'#details-'.$this->book->id);

    expect(DetailsReport::count())->toBe(0);
})->with(['vacío' => '', 'largo' => str_repeat('a', 501)]);

it('no oculta nada, por muchos que lo reporten', function () {
    foreach (range(1, 5) as $_) {
        reportDetails(User::factory()->create())->assertRedirect();
    }

    $this->get($this->public)->assertOk()->assertSeeText(['Platero y yo', 'Edición de 1965.']);
    expect($this->book->fresh()->isHidden())->toBeFalse();
});

it('un mismo miembro no repite el reporte: el segundo cambia el texto y vuelve a contar', function () {
    $reporter = User::factory()->create();
    reportDetails($reporter);
    DetailsReport::sole()->update(['resolved_at' => now()]);

    reportDetails($reporter, 'Y el título es «Platero y yo», sin más.');

    expect(DetailsReport::sole()->only(['body', 'resolved_at']))->toBe(['body' => 'Y el título es «Platero y yo», sin más.', 'resolved_at' => null]);
});

it('también con ISBN, y también quien lo registró', function () {
    $this->book->work->update(['isbn' => '9780306406157']);

    reportDetails($this->registrant)->assertRedirect();

    expect(DetailsReport::count())->toBe(1);
});

it('pide sesión y email verificado; la ficha solo enseña el botón a quien puede', function () {
    $this->post(route('reports.details.store', $this->book->public_id), ['details' => 'Algo'])->assertRedirect('/login');
    $unverified = User::factory()->unverified()->create();
    reportDetails($unverified)->assertRedirect(route('verification.notice'));

    $this->get($this->public)->assertDontSeeText('Reportar un error');
    $this->actingAs($unverified)->get($this->public)->assertDontSeeText('Reportar un error');
    $this->actingAs(User::factory()->create())->get($this->public)
        ->assertSeeText(['Reportar un error en los datos', 'Motivo: datos erróneos (título, autor o idioma).']);
});

it('desde la ficha pública no enseña el ZBID', function () {
    $html = strtolower((string) $this->actingAs(User::factory()->create())->get($this->public)->getContent());

    expect($html)->not->toContain(strtolower($this->book->zbid));
});

it('si el Referer es de otro sitio, vuelve a la ficha pública', function () {
    $this->actingAs(User::factory()->create())->from('https://otro.example/trampa')
        ->post(route('reports.details.store', $this->book->public_id), ['details' => 'Algo'])
        ->assertRedirect($this->public.'#details-'.$this->book->id);
});

it('un identificador que no existe da 404', function () {
    $this->actingAs(User::factory()->create())
        ->post(route('reports.details.store', str_repeat('h', 26)), ['details' => 'Algo'])
        ->assertNotFound();
});

it('«Cambiar el estado» enlaza a reportar desde la ficha', function () {
    $holder = User::factory()->create();
    $this->book->forceFill(['current_holder_id' => $holder->id, 'status' => BookStatus::OnShelf])->save();

    $this->actingAs($holder)->get(route('books.edit', $this->book->code()->formatted()))
        ->assertSeeText('¿Ves un error? Repórtalo desde la ficha y lo corregirá un moderador.')
        ->assertSee(route('books.show', $this->book->code()->formatted()).'#details-'.$this->book->id, false);

    // Si ya lo ha reportado, no le manda a un formulario que no verá
    reportDetails($holder);
    $this->actingAs($holder)->get(route('books.edit', $this->book->code()->formatted()))
        ->assertDontSeeText('¿Ves un error?');
});

describe('en el panel', function () {
    it('un miembro sin rol de moderación no los ve', function () {
        $this->actingAs(User::factory()->withRole(Role::Member)->create())->get('/admin/details-reports')->assertForbidden();
    });

    it('el moderador ve el libro, el texto y quién lo reportó, y lo marca como revisado', function () {
        reportDetails(User::factory()->create(['username' => 'reporta_lee']));
        $report = DetailsReport::sole();
        $this->actingAs(User::factory()->withRole(Role::Moderator)->create());

        Livewire::test(ListDetailsReports::class)
            ->assertCanSeeTableRecords([$report])
            ->assertSee(['Platero y yo', 'Juan Ramon Jimenez', 'El autor lleva tildes', 'reporta_lee'])
            ->callTableAction('resolve', $report)
            ->assertCanNotSeeTableRecords([$report]);

        expect($report->fresh()->resolved_at)->not->toBeNull();
    });

    it('un reporte repetido sube arriba, y el libro borrado no enlaza a una ficha que no existe', function () {
        reportDetails($old = User::factory()->create());
        $this->travel(1)->day();
        reportDetails(User::factory()->create(), 'Otro error');
        $this->travel(1)->day();
        reportDetails($old, 'Lo reporto otra vez');
        $this->book->delete();
        $this->actingAs(User::factory()->withRole(Role::Moderator)->create());

        Livewire::test(ListDetailsReports::class)
            ->assertCanSeeTableRecords(DetailsReport::query()->orderByDesc('updated_at')->get(), inOrder: true)
            ->assertDontSee(BookResource::getUrl('view', ['record' => $this->book->id]));
    });
});
