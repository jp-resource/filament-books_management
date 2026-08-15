<?php

namespace App\Filament\Pages;

use App\Actions\BorrowBook;
use App\Actions\ReturnBook;
use App\Enums\BookCopyStatus;
use App\Models\BookCopy;
use App\Models\Member;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Validation\ValidationException;

class CirculationDesk extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-arrow-right-circle';

    protected string $view = 'filament.pages.circulation-desk';

    protected static \UnitEnum|string|null $navigationGroup = 'Circulation';

    protected static ?int $navigationSort = 0;

    public ?array $borrowData = [];

    public ?array $returnData = [];

    public function mount(): void
    {
        $this->borrowForms->fill();
        $this->returnForms->fill();
    }

    protected function getForms(): array
    {
        return [
            'borrowForms',
            'returnForms',
        ];
    }

    public function borrowForms(Form $form): Form
    {
        return $form
            ->schema([
                Select::make('member_id')
                    ->label('Member')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->placeholder('Search member by name or code')
                    ->getSearchResultsUsing(function (string $search): array {
                        return Member::search($search)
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

    public function returnForms(Form $form): Form
    {
        return $form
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
        $data = $this->borrowForms->getState();
        $member = Member::find($data['member_id']);
        $bookCopy = BookCopy::find($data['book_copy_id']);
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

            $this->borrowForms->fill();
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
        $data = $this->returnForms->getState();
        $bookCopy = BookCopy::find($data['book_copy_id']);

        if ($bookCopy === null) {
            Notification::make()
                ->danger()
                ->title('Invalid selection')
                ->body('Please select a valid book copy.')
                ->send();

            return;
        }

        try {
            $loan = app(ReturnBook::class)->handle($bookCopy);

            Notification::make()
                ->success()
                ->title('Book returned successfully')
                ->send();

            $this->returnForms->fill();
        } catch (ValidationException $e) {
            Notification::make()
                ->danger()
                ->title('Cannot return')
                ->body(implode(' ', array_map('implode', $e->errors())))
                ->send();
        }
    }
}
