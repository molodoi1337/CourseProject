<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;

#[Fillable(['name', 'email', 'password', 'role_id', 'is_blocked', 'daily_new_limit', 'last_active_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'password' => 'hashed',   // пароль автоматически хэшируется (bcrypt)
            'is_blocked' => 'boolean',
            'daily_new_limit' => 'integer',
            'last_active_at' => 'datetime',
        ];
    }

    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /** Наборы, автором которых является пользователь. */
    public function decks(): HasMany
    {
        return $this->hasMany(Deck::class);
    }

    /** Изучаемые наборы («Мои наборы»). */
    public function studiedDecks(): BelongsToMany
    {
        return $this->belongsToMany(Deck::class)->withTimestamps();
    }

    public function progress(): HasMany
    {
        return $this->hasMany(CardProgress::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function hasRole(string $code): bool
    {
        return $this->role?->code === $code;
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Role::ADMIN);
    }

    public function isStudying(Deck $deck): bool
    {
        return $this->studiedDecks()->whereKey($deck->id)->exists();
    }
}
