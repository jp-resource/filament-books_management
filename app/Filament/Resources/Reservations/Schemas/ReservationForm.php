<?php

namespace App\Filament\Resources\Reservations\Schemas;

use Filament\Schemas\Schema;

class ReservationForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Reservations are not created or edited via forms.
                // Use ReserveBook action to create, CancelReservation action to change state.
            ]);
    }
}
