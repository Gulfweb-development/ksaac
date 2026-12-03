<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

// Case order = sidebar order.
enum NavigationGroup implements HasLabel
{
    case Ksaac;
    case Jac;
    case Shared;
    case Reports;
    case Settings;

    public function getLabel(): string
    {
        return match ($this) {
            self::Ksaac => __('KSAAC'),
            self::Jac => __('Journal of Arab Children'),
            self::Shared => __('Shared'),
            self::Reports => __('Reports'),
            self::Settings => __('Settings'),
        };
    }
}
