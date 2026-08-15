<?php

namespace App\Enums;

enum BookCopyStatus: string
{
    case Available = 'available';
    case Borrowed = 'borrowed';
    case Reserved = 'reserved';
    case Damaged = 'damaged';
    case Lost = 'lost';
    case Retired = 'retired';

    public function label(): string
    {
        return match ($this) {
            self::Available => 'Available',
            self::Borrowed => 'Borrowed',
            self::Reserved => 'Reserved',
            self::Damaged => 'Damaged',
            self::Lost => 'Lost',
            self::Retired => 'Retired',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Available => 'success',
            self::Borrowed => 'warning',
            self::Reserved => 'info',
            self::Damaged => 'danger',
            self::Lost => 'danger',
            self::Retired => 'gray',
        };
    }

    public function isBorrowable(): bool
    {
        return $this === self::Available;
    }
}
