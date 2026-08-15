<?php

namespace App\Filament\Resources\Fines\Tables;

use App\Actions\WaiveFine;
use App\Enums\FineStatus;
use App\Models\Fine;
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

class FinesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('loan.bookCopy.barcode')
                    ->label('Barcode')
                    ->searchable(),
                TextColumn::make('member.member_code')
                    ->label('Member')
                    ->searchable(),
                TextColumn::make('member.full_name')
                    ->label('Member Name')
                    ->limit(25),
                TextColumn::make('amount')
                    ->money('USD')
                    ->sortable(),
                TextColumn::make('reason')
                    ->searchable(),
                TextColumn::make('status')
                    ->badge()
                    ->color(fn (FineStatus $state): string => $state->color()),
                TextColumn::make('paid_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),
                TextColumn::make('waived_at')
                    ->dateTime()
                    ->sortable()
                    ->placeholder('-')
                    ->toggleable(),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->options(FineStatus::class),
                SelectFilter::make('reason')
                    ->options([
                        'overdue' => 'Overdue',
                        'damaged' => 'Damaged',
                        'lost' => 'Lost',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('waive')
                    ->label('Waive')
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->visible(fn (Fine $record): bool => $record->status === FineStatus::Outstanding)
                    ->requiresConfirmation()
                    ->modalHeading('Waive this fine?')
                    ->action(function (Fine $record) {
                        try {
                            app(WaiveFine::class)->handle($record);
                            Notification::make()
                                ->success()
                                ->title('Fine waived')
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
