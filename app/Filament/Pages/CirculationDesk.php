<?php

namespace App\Filament\Pages;

use App\Actions\BorrowBook;
use App\Actions\ReturnBook;
use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use App\Models\Member;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Schema;
use Illuminate\Validation\ValidationException;

class CirculationDesk extends Page
{
    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-right-circle';

    protected string $view = 'filament.pages.circulation-desk';

    protected static ?int $navigationSort = 0;

    public ?array $borrowData = [];

    public ?array $returnData = [];

    public static function getNavigationGroup(): ?string
    {
        return 'Circulation';
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->isAdmin() || auth()->user()?->isLibrarian();
    }

    public function mount(): void
    {
        $this->fillForms();
    }

    protected function fillForms(): void
    {
        $this->borrowData = [];
        $this->returnData = [];
    }

    public function borrowForm(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('member_id')
                    ->label('Member')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->placeholder('Search member by name or code')
                    ->getSearchResultsUsing(function (string $search): array {
                        return Member::where('first_name', 'ilike', "%{$search}%")
                            ->orWhere('last_name', 'ilike', "%{$search}%")
                            ->orWhere('member_code', 'ilike', "%{$search}%")
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn (Member $member) => [
                                $member->id => "{$member->member_code} — {$member->fullName()}",
                            ])
                            ->toArray();
                    })
                    ->getOptionLabelUsing(fn ($value): ?string => Member::find($value)?->fullName()),
                Select::make('book_copy_id')
                    ->label('Book Copy')
                    ->required()
                    ->searchable()
                    ->placeholder('Scan or search barcode')
                    ->getSearchResultsUsing(function (string $search): array {
                        return BookCopy::where('barcode', 'ilike', "%{$search}%")
                            ->where('status', BookCopyStatus::Available->value)
                            ->with('book:id,title')
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(fn (BookCopy $copy) => [
                                $copy->id => "{$copy->barcode} — {$copy->book?->title}",
                            ])
                            ->toArray();
                    })
                    ->getOptionLabelUsing(fn ($value): ?string => BookCopy::find($value)?->barcode),
                TextInput::make('loan_days')
                    ->label('Loan Duration (days)')
                    ->numeric()
                    ->default(14)
                    ->minValue(1)
                    ->maxValue(30),
            ])
            ->statePath('borrowData');
    }

    public function returnForm(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Select::make('book_copy_id')
                    ->label('Book Copy')
                    ->required()
                    ->searchable()
                    ->placeholder('Scan or search barcode')
                    ->getSearchResultsUsing(function (string $search): array {
                        return BookCopy::where('barcode', 'ilike', "%{$search}%")
                            ->where('status', BookCopyStatus::Borrowed->value)
                            ->with(['book:id,title', 'activeLoan.member:id,first_name,last_name'])
                            ->limit(50)
                            ->get()
                            ->mapWithKeys(function (BookCopy $copy): array {
                                $loan = $copy->activeLoan->first();
                                $member = $loan?->member;
                                $memberName = $member ? "{$member->first_name} {$member->last_name}" : 'Unknown';

                                return [
                                    $copy->id => "{$copy->barcode} — {$copy->book?->title} ({$memberName})",
                                ];
                            })
                            ->toArray();
                    })
                    ->getOptionLabelUsing(fn ($value): ?string => BookCopy::find($value)?->barcode),
            ])
            ->statePath('returnData');
    }

    public function borrow(): void
    {
        $data = $this->borrowData;
        $member = Member::find($data['member_id'] ?? null);
        $bookCopy = BookCopy::find($data['book_copy_id'] ?? null);
        $loanDays = (int) ($data['loan_days'] ?? 14);

        if ($member === null || $bookCopy === null) {
            Notification::make()
                ->danger()
                ->title('Invalid selection')
                ->body('Please select a valid member and book copy.')
                ->send();

            return;
        }

        try {
            $loan = app(BorrowBook::class)->handle($member, $bookCopy, $loanDays);

            Notification::make()
                ->success()
                ->title('Book borrowed successfully')
                ->body("Due date: {$loan->due_date->toDateString()}")
                ->send();

            $this->fillForms();
        } catch (ValidationException $e) {
            Notification::make()
                ->danger()
                ->title('Cannot borrow')
                ->body(implode(' ', array_map('implode', $e->errors())))
                ->send();
        }
    }

    public function returnBook(): void
    {
        $data = $this->returnData;
        $bookCopy = BookCopy::find($data['book_copy_id'] ?? null);

        if ($bookCopy === null) {
            Notification::make()
                ->danger()
                ->title('Invalid selection')
                ->body('Please select a valid book copy.')
                ->send();

            return;
        }

        try {
            app(ReturnBook::class)->handle($bookCopy);

            Notification::make()
                ->success()
                ->title('Book returned successfully')
                ->send();

            $this->fillForms();
        } catch (ValidationException $e) {
            Notification::make()
                ->danger()
                ->title('Cannot return')
                ->body(implode(' ', array_map('implode', $e->errors())))
                ->send();
        }
    }
}
