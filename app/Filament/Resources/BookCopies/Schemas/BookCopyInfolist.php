<?php

namespace App\Filament\Resources\BookCopies\Schemas;

use App\Enums\BookCopyCondition;
use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookCopyInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Copy Details')
                    ->schema([
                        TextEntry::make('book.title')
                            ->label('Book')
                            ->url(fn (BookCopy $record): string => route('filament.admin.resources.books.view', $record->book_id))
                            ->color('primary'),
                        TextEntry::make('barcode'),
                        TextEntry::make('acquisition_date')
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('acquisition_cost')
                            ->money()
                            ->placeholder('-'),
                        TextEntry::make('shelf')
                            ->placeholder('-'),
                        TextEntry::make('location')
                            ->placeholder('-'),
                        TextEntry::make('condition')
                            ->badge()
                            ->formatStateUsing(fn (BookCopyCondition $state): string => $state->label()),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (BookCopyStatus $state): string => $state->color())
                            ->formatStateUsing(fn (BookCopyStatus $state): string => $state->label()),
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
                            ->visible(fn (BookCopy $record): bool => $record->trashed()),
                    ])->columns(3),
            ]);
    }
}
