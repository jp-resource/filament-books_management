<?php

namespace App\Filament\Resources\Members\Schemas;

use App\Enums\MemberStatus;
use App\Models\Member;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MemberInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Personal Information')
                    ->schema([
                        TextEntry::make('member_code'),
                        TextEntry::make('first_name'),
                        TextEntry::make('last_name'),
                        TextEntry::make('email')
                            ->placeholder('-'),
                        TextEntry::make('phone')
                            ->placeholder('-'),
                        TextEntry::make('address')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ])->columns(2),
                Section::make('Membership')
                    ->schema([
                        TextEntry::make('membership_start_date')
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('membership_expiry_date')
                            ->date()
                            ->placeholder('-'),
                        TextEntry::make('status')
                            ->badge()
                            ->color(fn (string $state): string => MemberStatus::from($state)->color())
                            ->formatStateUsing(fn (string $state): string => MemberStatus::from($state)->label()),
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
                            ->visible(fn (Member $record): bool => $record->trashed()),
                    ])->columns(3),
            ]);
    }
}
