<?php

namespace App\Filament\Resources\BookCopies\Schemas;

use App\Enums\BookCopyCondition;
use App\Enums\BookCopyStatus;
use App\Filament\Resources\BookCopies\Pages\EditBookCopy;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class BookCopyForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Copy Details')
                    ->schema([
                        Select::make('book_id')
                            ->relationship('book', 'title')
                            ->searchable()
                            ->preload()
                            ->required(),
                        TextInput::make('barcode')
                            ->required()
                            ->maxLength(50)
                            ->unique(ignoreRecord: true),
                        DatePicker::make('acquisition_date'),
                        TextInput::make('acquisition_cost')
                            ->numeric()
                            ->prefix('$'),
                        TextInput::make('shelf')
                            ->maxLength(50),
                        TextInput::make('location')
                            ->maxLength(100),
                        Select::make('condition')
                            ->options(collect(BookCopyCondition::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))
                            ->required(),
                        Select::make('status')
                            ->options(collect(BookCopyStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()]))
                            ->required()
                            ->visible(fn ($livewire) => $livewire instanceof EditBookCopy),
                    ])->columns(2),
            ]);
    }
}
