<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum ImageType: string implements HasLabel
{
    case PROBLEM = 'problem';
    case COMPLETED = 'completed';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::PROBLEM => 'Problem Image',
            self::COMPLETED => 'Completed Work Image',
        };
    }
}
