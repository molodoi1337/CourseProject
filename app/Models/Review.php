<?php

namespace App\Models;

use App\Enums\Rating;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Запись журнала повторений.
 */
#[Fillable(['user_id', 'card_id', 'rating', 'interval_before', 'interval_after', 'ease_factor_after', 'reviewed_at'])]
#[WithoutTimestamps]
class Review extends Model
{
    protected function casts(): array
    {
        return [
            'rating' => Rating::class,
            'interval_before' => 'integer',
            'interval_after' => 'integer',
            'ease_factor_after' => 'float',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function card(): BelongsTo
    {
        return $this->belongsTo(Card::class);
    }
}
