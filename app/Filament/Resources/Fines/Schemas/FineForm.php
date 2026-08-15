<?php

namespace App\Filament\Resources\Fines\Schemas;

use Filament\Schemas\Schema;

class FineForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Fines are not created or edited via forms.
                // Created by ReturnBook action, waived by WaiveFine action.
            ]);
    }
}
