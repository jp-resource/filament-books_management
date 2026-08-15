<?php

namespace App\Filament\Resources\Loans\Schemas;

use Filament\Schemas\Schema;

class LoanForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Loans are not created or edited via forms.
                // Use BorrowBook action to create, ReturnBook action to change state.
            ]);
    }
}
