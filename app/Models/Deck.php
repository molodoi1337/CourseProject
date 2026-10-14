<?php

namespace App\Models;

use App\Enums\Level;
use Database\Factories\DeckFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Набор слов.
 */
#[Fillable(['title', 'description', 'language_id', 'category_id', 'level', 'is_public', 'published_at'])]
class Deck extends Model
{
    /** @use HasFactory<DeckFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'level' => Level::class,
            'is_public' => 'boolean',
            'published_at' => 'datetime',
        ];
    }

    /** Автор набора. */
    public function owner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function language(): BelongsTo
    {
        return $this->belongsTo(Language::class);
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function cards(): HasMany
    {
        return $this->hasMany(Card::class);
    }

    /** Пользователи, которые изучают набор. */
    public function learners(): BelongsToMany
    {
        return $this->belongsToMany(User::class)->withTimestamps();
    }

    /** Только опубликованные в каталоге наборы. */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('is_public', true);
    }

    /** Поиск по названию и описанию. */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $term = trim((string) $term);
        if ($term === '') {
            return;
        }

        $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
                ->orWhere('description', 'like', "%{$term}%");
        });
    }

    public function isOwnedBy(?User $user): bool
    {
        return $user !== null && $this->user_id === $user->id;
    }
}
