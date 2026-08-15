<?php

namespace App\Filament\Resources\Books\Schemas;

use Filament\Infolists\Components\Section;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class BookInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Book Information')
                    ->schema([
                        TextEntry::make('title'),
                        TextEntry::make('subtitle')
                            ->placeholder('-'),
                        TextEntry::make('isbn')
                            ->placeholder('-'),
                        TextEntry::make('publisher.name')
                            ->label('Publisher')
                            ->placeholder('-'),
                        TextEntry::make('edition')
                            ->placeholder('-'),
                        TextEntry::make('publication_date')
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('language')
                            ->placeholder('-'),
                        TextEntry::make('page_count')
                            ->numeric()
                            ->placeholder('-'),
                        TextEntry::make('description')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])->columns(2),
                Section::make('Authors & Categories')
                    ->schema([
                        TextEntry::make('authors.name')
                            ->label('Authors')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('categories.name')
                            ->label('Categories')
                            ->badge()
                            ->placeholder('-'),
                    ])->columns(2),
            ]);
    }
}
