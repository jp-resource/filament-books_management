<?php

namespace App\Filament\Resources\BookCopies\Tables;

use App\Enums\BookCopyCondition;
use App\Enums\BookCopyStatus;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class BookCopiesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('barcode')
                    ->searchable(),
                TextColumn::make('book.title')
                    ->searchable(limit: 50),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (string $state): string => BookCopyStatus::from($state)->color()),
                TextColumn::make('condition')
                    ->badge(),
                TextColumn::make('location')
                    ->searchable(),
                TextColumn::make('shelf')
                    ->searchable(),
                TextColumn::make('acquisition_date')
                    ->date()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(collect(BookCopyStatus::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
                SelectFilter::make('condition')
                    ->options(collect(BookCopyCondition::cases())->mapWithKeys(fn ($c) => [$c->value => $c->label()])),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                    ForceDeleteBulkAction::make(),
                    RestoreBulkAction::make(),
                ]),
            ]);
    }
}
