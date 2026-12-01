<?php

namespace App\Enums;

/** Por qué se reporta un contenido (#223, ADR-0021) */
enum ReportReason: string
{
    case Offensive = 'offensive';
    case Spam = 'spam';
    case PersonalData = 'personal_data';
    case Other = 'other';

    public function label(): string
    {
        return match ($this) {
            self::Offensive => __('Offensive or insulting'),
            self::Spam => __('Spam or advertising'),
            self::PersonalData => __('Shows personal data'),
            self::Other => __('Other reason'),
        };
    }
}
