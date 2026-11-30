<?php

use App\Enums\Role;
use App\Enums\ZoneKind;
use App\Enums\ZoneMode;
use App\Enums\ZoneSource;
use App\Filament\Pages\ManageModeration;
use App\Filament\Resources\Books\BookResource;
use App\Filament\Resources\Books\Pages\ListBooks;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\Pages\ListUsers;
use App\Filament\Resources\Users\Pages\ViewUser;
use App\Models\Book;
use App\Models\User;
use App\Settings\ModerationSettings;
use Clickbar\Magellan\Data\Geometries\Point;
use Livewire\Livewire;

/*
| Panel de administración con Filament (#220): moderador y admin entran;
| solo el admin asigna roles, ve las zonas y toca la configuración.
*/

beforeEach(function () {
    $this->admin = User::factory()->withRole(Role::Admin)->create();
    $this->moderator = User::factory()->withRole(Role::Moderator)->create();
    $this->member = User::factory()->withRole(Role::Member)->create(['username' => 'lector_1984']);
});

it('manda a entrar a quien no tiene sesión', function () {
    $this->get('/admin')->assertRedirect('/login');
});

it('no deja entrar a un miembro sin rol de moderación', function () {
    $this->actingAs($this->member)->get('/admin')->assertForbidden();
});

it('un moderador sin el email verificado no entra', function () {
    $unverified = User::factory()->unverified()->withRole(Role::Moderator)->create();

    $this->actingAs($unverified)->get('/admin')->assertForbidden();
});

it('deja entrar al moderador y al admin', function (string $who) {
    $this->actingAs($this->{$who})->get('/admin')->assertOk();
})->with(['moderator', 'admin']);

it('el panel sale en español, como la web', function () {
    $this->actingAs($this->moderator)->get('/admin/users')->assertOk()->assertSee('Usuarios')->assertSee('Miembro desde');
});

it('el moderador ve la lista de usuarios y su detalle', function () {
    $this->actingAs($this->moderator);

    Livewire::test(ListUsers::class)->assertCanSeeTableRecords([$this->member]);
    $this->get("/admin/users/{$this->member->id}")->assertOk()->assertSee('lector_1984');
});

it('la zona de un usuario solo la ve el admin', function () {
    $this->member->homeZone()->create([
        'kind' => ZoneKind::Home, 'mode' => ZoneMode::Radius, 'source' => ZoneSource::Map,
        'location' => Point::makeGeodetic(41.403, 2.157), 'radius_m' => 2500,
    ]);

    $this->actingAs($this->moderator);
    Livewire::test(ViewUser::class, ['record' => $this->member->id])->assertDontSee('41.403');

    $this->actingAs($this->admin);
    Livewire::test(ViewUser::class, ['record' => $this->member->id])->assertSee('41.403');
});

it('solo el admin asigna roles', function () {
    $this->actingAs($this->moderator)->get("/admin/users/{$this->member->id}/edit")->assertForbidden();

    $this->actingAs($this->admin);
    Livewire::test(EditUser::class, ['record' => $this->member->id])
        ->fillForm(['roles' => [Role::Member->value, Role::Moderator->value]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($this->member->fresh()->hasRole(Role::Moderator))->toBeTrue();
});

it('un usuario no se queda sin roles', function () {
    $this->actingAs($this->admin);

    Livewire::test(EditUser::class, ['record' => $this->member->id])
        ->fillForm(['roles' => []])
        ->call('save')
        ->assertHasFormErrors(['roles']);

    expect($this->member->fresh()->hasRole(Role::Member))->toBeTrue();
});

it('el admin no puede cambiarse sus propios roles', function () {
    $this->actingAs($this->admin)->get("/admin/users/{$this->admin->id}/edit")->assertForbidden();
});

it('nadie crea ni borra usuarios desde el panel', function () {
    $this->actingAs($this->admin);

    Livewire::test(ListUsers::class)->assertActionDoesNotExist('create');
    $this->get('/admin/users/create')->assertNotFound();
});

it('los libros se ven en el panel, pero solo en lectura', function () {
    $book = Book::factory()->create();
    $this->actingAs($this->moderator);

    Livewire::test(ListBooks::class)->assertCanSeeTableRecords([$book]);
    $this->get("/admin/books/{$book->id}")->assertOk()->assertSee($book->zbid);
    $this->get('/admin/books/abc')->assertNotFound();
    $this->get('/admin/books/99999999999999999999')->assertNotFound();
    expect(BookResource::hasPage('edit'))->toBeFalse()
        ->and(BookResource::hasPage('create'))->toBeFalse();
});

it('el umbral de reportes vale 3 por defecto', function () {
    expect(app(ModerationSettings::class)->report_threshold)->toBe(3);
});

it('solo el admin cambia el umbral de reportes', function () {
    $this->actingAs($this->moderator)->get('/admin/manage-moderation')->assertForbidden();

    $this->actingAs($this->admin);
    Livewire::test(ManageModeration::class)
        ->fillForm(['report_threshold' => 5])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(app(ModerationSettings::class)->refresh()->report_threshold)->toBe(5);
});

it('el umbral de reportes es un entero de 1 en adelante', function (mixed $value) {
    $this->actingAs($this->admin);

    Livewire::test(ManageModeration::class)
        ->fillForm(['report_threshold' => $value])
        ->call('save')
        ->assertHasFormErrors(['report_threshold']);
})->with([0, -1, null, 'tres']);
