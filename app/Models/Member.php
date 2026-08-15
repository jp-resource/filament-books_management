<?php

namespace App\Models;

use App\Enums\FineStatus;
use App\Enums\LoanStatus;
use App\Enums\MemberStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'member_code',
        'first_name',
        'last_name',
        'email',
        'phone',
        'address',
        'membership_start_date',
        'membership_expiry_date',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'membership_start_date' => 'date',
            'membership_expiry_date' => 'date',
            'status' => MemberStatus::class,
        ];
    }

    public function loans(): HasMany
    {
        return $this->hasMany(Loan::class);
    }

    public function activeLoans(): HasMany
    {
        return $this->hasMany(Loan::class)->whereIn('status', [
            LoanStatus::Active->value,
            LoanStatus::Overdue->value,
        ]);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function fines(): HasMany
    {
        return $this->hasMany(Fine::class);
    }

    public function outstandingFines(): HasMany
    {
        return $this->fines()->where('status', FineStatus::Outstanding->value);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('first_name', 'ilike', "%{$term}%")
                ->orWhere('last_name', 'ilike', "%{$term}%")
                ->orWhere('member_code', 'ilike', "%{$term}%")
                ->orWhere('email', 'ilike', "%{$term}%");
        });
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', MemberStatus::Active->value);
    }

    public function canBorrow(): bool
    {
        return $this->status?->canBorrow() ?? false;
    }

    public function fullName(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
