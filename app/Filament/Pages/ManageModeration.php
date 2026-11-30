<?php

namespace App\Filament\Pages;

use App\Models\User;
use App\Settings\ModerationSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Pages\SettingsPage;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Configuración de la moderación (#220). Solo el admin; de momento, el umbral
 * de reportes que oculta un contenido (ADR-0021).
 */
class ManageModeration extends SettingsPage
{
    protected static string $settings = ModerationSettings::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isAdmin();
    }

    public static function getNavigationLabel(): string
    {
        return __('Settings');
    }

    public function getTitle(): string
    {
        return __('Moderation settings');
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('report_threshold')
                    ->label(__('Reports to hide content'))
                    ->helperText(__('When a note, a journal comment or a review reaches this number of reports, it is hidden until a moderator restores it.'))
                    ->integer()
                    ->minValue(1)
                    ->maxValue(100)
                    ->required(),
            ]);
    }
}
