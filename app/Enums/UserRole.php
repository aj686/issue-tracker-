<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;
use Filament\Support\Contracts\HasColor;

enum UserRole: string implements HasLabel, HasColor
{
    case ADMIN = 'admin';
    case OPERATOR = 'operator';
    case MECHANIC = 'mechanic';

    public function getLabel(): ?string
    {
        return match ($this) {
            self::ADMIN => 'Management (Admin)',
            self::OPERATOR => 'Operator',
            self::MECHANIC => 'Mechanic/Pomen',
        };
    }

    public function getColor(): string|array|null
    {
        return match ($this) {
            self::ADMIN => 'danger',
            self::OPERATOR => 'primary',
            self::MECHANIC => 'success',
        };
    }
}
