<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use Filament\Forms\Components\CheckboxList;
use Filament\Schemas\Schema;

/**
 * Solo los roles (#220): los roles base existen por migración y aquí se asignan.
 */
class UserForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                CheckboxList::make('roles')
                    ->label(__('Roles'))
                    ->options(Role::options())
                    ->required()
                    ->in(array_keys(Role::options())),
            ]);
    }
}
