<?php

namespace App\Models;

use App\Enums\BookCopyStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Book extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'subtitle',
        'isbn',
        'publisher_id',
        'edition',
        'publication_date',
        'language',
        'page_count',
        'description',
        'cover',
    ];

    protected function casts(): array
    {
        return [
            'publication_date' => 'date',
            'page_count' => 'integer',
        ];
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(Publisher::class);
    }

    public function authors(): BelongsToMany
    {
        return $this->belongsToMany(Author::class);
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function copies(): HasMany
    {
        return $this->hasMany(BookCopy::class);
    }

    public function availableCopies(): HasMany
    {
        return $this->hasMany(BookCopy::class)->where('status', BookCopyStatus::Available->value);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (blank($term)) {
            return $query;
        }

        return $query->where(function (Builder $query) use ($term): void {
            $query->where('title', 'ilike', "%{$term}%")
                ->orWhere('isbn', 'ilike', "%{$term}%")
                ->orWhere('subtitle', 'ilike', "%{$term}%");
        });
    }

    public function scopeAvailable(Builder $query): Builder
    {
        return $query->whereHas('copies', function (Builder $query): void {
            $query->where('status', BookCopyStatus::Available->value);
        });
    }
}
