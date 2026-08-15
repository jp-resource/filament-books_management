<?php

namespace App\Filament\Resources\Reservations\Tables;

use App\Actions\CancelReservation;
use App\Enums\ReservationStatus;
use App\Models\Reservation;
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
use Filament\Tables\Table;

class ReservationsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('book.title')
                    ->label('Book')
                    ->searchable(limit: 50)
                    ->limit(30),
                TextColumn::make('member.member_code')
                    ->label('Member')
                    ->searchable(),
                TextColumn::make('member.full_name')
                    ->label('Member Name')
                    ->limit(25),
                TextColumn::make('reserved_at')
                    ->dateTime()
                    ->sortable(),
                TextColumn::make('expiry_date')
                    ->date()
                    ->sortable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (ReservationStatus $state): string => $state->color()),
                TextColumn::make('bookCopy.barcode')
                    ->label('Allocated Copy')
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(ReservationStatus::class),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('cancel')
                    ->label('Cancel')
                    ->icon(Heroicon::OutlinedXCircle)
                    ->visible(fn (Reservation $record): bool => $record->status === ReservationStatus::Pending)
                    ->requiresConfirmation()
                    ->modalHeading('Cancel this reservation?')
                    ->action(function (Reservation $record) {
                        try {
                            app(CancelReservation::class)->handle($record);
                            Notification::make()
                                ->success()
                                ->title('Reservation cancelled')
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
