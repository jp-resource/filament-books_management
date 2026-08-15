<?php

namespace App\Filament\Resources\Loans\Tables;

use App\Actions\ReturnBook;
use App\Enums\LoanStatus;
use App\Models\Loan;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\ForceDeleteBulkAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;

class LoansTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('bookCopy.barcode')
                    ->label('Barcode')
                    ->searchable(),
                TextColumn::make('bookCopy.book.title')
                    ->label('Book')
                    ->searchable(limit: 50)
                    ->limit(30),
                TextColumn::make('member.member_code')
                    ->label('Member')
                    ->searchable(),
                TextColumn::make('member.full_name')
                    ->label('Member Name')
                    ->limit(25),
                TextColumn::make('borrowed_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('due_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('returned_at')
                    ->dateTime()
                    ->sortable()
                    ->toggleable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (LoanStatus $state): string => $state->color()),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(LoanStatus::class),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('return')
                    ->label('Return')
                    ->icon(Heroicon::OutlinedArrowLeftCircle)
                    ->visible(fn (Loan $record): bool => $record->status === LoanStatus::Active)
                    ->requiresConfirmation()
                    ->modalHeading('Return this book')
                    ->action(function (Loan $record) {
                        try {
                            app(ReturnBook::class)->handle($record->bookCopy);
                            Notification::make()
                                ->success()
                                ->title('Book returned successfully')
                                ->send();
                        } catch (\Exception $e) {
                            Notification::make()
                                ->danger()
                                ->title('Error')
                                ->body($e->getMessage())
                                ->send();
                        }
                    }),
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
