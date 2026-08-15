<?php

namespace App\Filament\Resources\Reservations\Schemas;

use App\Enums\ReservationStatus;
use App\Models\Reservation;
use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ReservationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Book')
                    ->schema([
                        TextEntry::make('book.title')
                            ->label('Title'),
                        TextEntry::make('book.isbn')
                            ->label('ISBN')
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
                Section::make('Reservation Details')
                    ->schema([
                        TextEntry::make('reserved_at')
                            ->dateTime(),
                        TextEntry::make('expiry_date')
                            ->date(),
                        TextEntry::make('fulfilled_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('cancelled_at')
                            ->dateTime()
                            ->placeholder('-'),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (ReservationStatus $state): string => $state->color()),
                    ])->columns(2),
                Section::make('Allocated Copy')
                    ->schema([
                        TextEntry::make('bookCopy.barcode')
                            ->label('Barcode')
                            ->placeholder('-'),
                        TextEntry::make('bookCopy.condition')
                            ->label('Condition')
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
                            ->visible(fn (Reservation $record): bool => $record->trashed()),
                    ])->columns(3),
            ]);
    }
}
