<?php

namespace App\Filament\Resources\Loans\Schemas;

use App\Enums\LoanStatus;
use App\Models\Loan;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class LoanInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Book Copy')
                    ->schema([
                        TextEntry::make('bookCopy.barcode')
                            ->label('Barcode'),
                        TextEntry::make('bookCopy.book.title')
                            ->label('Book'),
                        TextEntry::make('bookCopy.condition')
                            ->label('Condition'),
                    ])->columns(3),
                Section::make('Member')
                    ->schema([
                        TextEntry::make('member.member_code')
                            ->label('Member Code'),
                        TextEntry::make('member.full_name')
                            ->label('Name'),
                        TextEntry::make('member.email')
                            ->label('Email'),
                    ])->columns(3),
                Section::make('Loan Details')
                    ->schema([
                        TextEntry::make('borrowed_at')
                            ->dateTime(),
                        TextEntry::make('due_date')
                            ->date(),
                        TextEntry::make('returned_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (LoanStatus $state): string => $state->color()),
                    ])->columns(2),
                Section::make('Related Fines')
                    ->schema([
                        TextEntry::make('fines.amount')
                            ->label('Amount')
                            ->money('USD')
                            ->placeholder('-'),
                        TextEntry::make('fines.reason')
                            ->label('Reason')
                            ->placeholder('-'),
                        TextEntry::make('fines.status')
                            ->label('Status')
                            ->badge()
                            ->placeholder('-'),
                    ])->columns(3),
                Section::make('Timestamps')
                    ->schema([
                        TextEntry::make('created_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('updated_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('deleted_at')
                            ->dateTime()
                            ->visible(fn (Loan $record): bool => $record->trashed()),
                    ])->columns(3),
            ]);
    }
}
