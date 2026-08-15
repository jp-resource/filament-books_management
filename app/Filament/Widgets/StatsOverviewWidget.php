<?php

namespace App\Filament\Widgets;

use App\Enums\BookCopyStatus;
use App\Enums\FineStatus;
use App\Enums\LoanStatus;
use App\Enums\MemberStatus;
use App\Enums\ReservationStatus;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\Member;
use App\Models\Reservation;
use Filament\Widgets\StatsOverviewWidget as BaseWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class StatsOverviewWidget extends BaseWidget
{
    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        return [
            Stat::make('Total Books', Book::count())
                ->description('Unique titles in catalogue')
                ->icon('heroicon-o-book-open')
                ->color('primary'),

            Stat::make('Available Copies', BookCopy::where('status', BookCopyStatus::Available->value)->count())
                ->description('Copies ready to borrow')
                ->icon('heroicon-o-check-circle')
                ->color('success'),

            Stat::make('Borrowed Copies', BookCopy::where('status', BookCopyStatus::Borrowed->value)->count())
                ->description('Currently on loan')
                ->icon('heroicon-o-arrow-right-circle')
                ->color('warning'),

            Stat::make('Overdue Loans', Loan::where('status', LoanStatus::Overdue->value)->count())
                ->description('Past due date')
                ->icon('heroicon-o-clock')
                ->color('danger'),

            Stat::make('Pending Reservations', Reservation::where('status', ReservationStatus::Pending->value)->count())
                ->description('Waiting to be fulfilled')
                ->icon('heroicon-o-bookmark')
                ->color('info'),

            Stat::make('Active Members', Member::where('status', MemberStatus::Active->value)->count())
                ->description('Can borrow books')
                ->icon('heroicon-o-users')
                ->color('primary'),

            Stat::make('Outstanding Fines', '$'.number_format(
                (float) Fine::where('status', FineStatus::Outstanding->value)->sum('amount'),
                2
            ))
                ->description('Total unpaid fines')
                ->icon('heroicon-o-currency-dollar')
                ->color('danger'),
        ];
    }
}
