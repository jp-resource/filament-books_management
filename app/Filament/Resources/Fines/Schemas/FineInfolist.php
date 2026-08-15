<?php

namespace App\Filament\Resources\Fines\Schemas;

use App\Enums\FineStatus;
use App\Models\Fine;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class FineInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Loan & Book Copy')
                    ->schema([
                        TextEntry::make('loan.bookCopy.barcode')
                            ->label('Barcode'),
                        TextEntry::make('loan.bookCopy.book.title')
                            ->label('Book'),
                        TextEntry::make('loan.borrowed_at')
                            ->label('Borrowed At')
                            ->dateTime(),
                        TextEntry::make('loan.returned_at')
                            ->label('Returned At')
                            ->dateTime()
                            ->placeholder('-'),
                    ])->columns(2),
                Section::make('Member')
                    ->schema([
                        TextEntry::make('member.member_code')
                            ->label('Member Code'),
                        TextEntry::make('member.full_name')
                            ->label('Name'),
                        TextEntry::make('member.email')
                            ->label('Email'),
                    ])->columns(3),
                Section::make('Fine Details')
                    ->schema([
                        TextEntry::make('amount')
                            ->money('USD'),
                        TextEntry::make('reason'),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (FineStatus $state): string => $state->color()),
                        TextEntry::make('paid_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('waived_at')
                            ->dateTime()
                            ->placeholder('-'),
                    ])->columns(2),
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
                            ->visible(fn (Fine $record): bool => $record->trashed()),
                    ])->columns(3),
            ]);
    }
}
