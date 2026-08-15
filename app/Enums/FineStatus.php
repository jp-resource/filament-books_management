<?php

namespace App\Enums;

enum FineStatus: string
{
    case Outstanding = 'outstanding';
    case Paid = 'paid';
    case Waived = 'waived';

    public function label(): string
    {
        return match ($this) {
            self::Outstanding => 'Outstanding',
            self::Paid => 'Paid',
            self::Waived => 'Waived',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Outstanding => 'danger',
            self::Paid => 'success',
            self::Waived => 'gray',
        };
    }
}
