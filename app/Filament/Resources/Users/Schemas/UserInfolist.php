<?php

namespace App\Filament\Resources\Users\Schemas;

use App\Enums\Role;
use App\Models\User;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\Gate;

/**
 * Detalle de un usuario en el panel (#220), en lectura. La zona solo la ve el
 * admin (UserPolicy::viewZone).
 */
class UserInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make(__('Account'))->columns(2)->schema(self::account()),
                Section::make(__('Home zone'))->columns(3)->schema(self::zone())
                    ->visible(fn (User $record) => Gate::allows('viewZone', $record)),
            ]);
    }

    /**
     * @return list<TextEntry|IconEntry>
     */
    private static function account(): array
    {
        return [
            TextEntry::make('username')->label(__('Username')),
            TextEntry::make('email')->label(__('Email')),
            TextEntry::make('roles.name')->label(__('Roles'))->badge()
                ->formatStateUsing(fn (string $state) => Role::tryFrom($state)?->label() ?? $state),
            IconEntry::make('email_verified_at')->label(__('Email verified'))->boolean(),
            TextEntry::make('created_at')->label(__('Member since'))->date(),
        ];
    }

    /**
     * @return list<TextEntry|IconEntry>
     */
    private static function zone(): array
    {
        return [
            TextEntry::make('homeZone.location')->label(__('Point'))->placeholder(__('No zone'))
                ->state(fn (User $record) => self::point($record)),
            TextEntry::make('homeZone.radius_m')->label(__('Radius'))->suffix(' m'),
            IconEntry::make('homeZone.is_active')->label(__('Active'))->boolean(),
        ];
    }

    /** Latitud y longitud del punto (ya redondeado al guardarlo, #18) */
    private static function point(User $user): ?string
    {
        $location = $user->homeZone?->location;

        return $location === null ? null : sprintf('%.3f, %.3f', $location->getLatitude(), $location->getLongitude());
    }
}
