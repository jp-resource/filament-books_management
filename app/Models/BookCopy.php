<?php

namespace App\Models;

use App\Enums\BookCopyCondition;
use App\Enums\BookCopyStatus;
use App\Enums\LoanStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class BookCopy extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'book_id',
        'barcode',
        'acquisition_date',
        'acquisition_cost',
        'shelf',
        'location',
        'condition',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'acquisition_date' => 'date',
            'acquisition_cost' => 'decimal:2',
            'status' => BookCopyStatus::class,
            'condition' => BookCopyCondition::class,
        ];
    }

    public function book(): BelongsTo
    {
        return $this->belongsTo(Book::class);
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function activeLoan(): HasMany
    {
        return $this->loans()->where('status', LoanStatus::Active->value);
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->where('status', BookCopyStatus::Available->value);
    }

    public function isBorrowable(): bool
    {
        return $this->status === BookCopyStatus::Available;
    }
}
