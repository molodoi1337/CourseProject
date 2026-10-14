<?php

namespace App\Models;

use App\Enums\CardStatus;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Прогресс изучения карточки пользователем (параметры алгоритма SM-2).
 */
#[Table('card_progress')]
#[Fillable(['user_id', 'card_id', 'repetitions', 'interval_days', 'ease_factor', 'lapses', 'due_at', 'last_reviewed_at'])]
class CardProgress extends Model
{
    protected function casts(): array
    {
        return [
            'repetitions' => 'integer',
            'interval_days' => 'integer',
            'ease_factor' => 'float',
            'lapses' => 'integer',
            'due_at' => 'datetime',
            'last_reviewed_at' => 'datetime',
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

    public function status(): CardStatus
    {
        return CardStatus::fromInterval($this->interval_days);
    }

    public function isDue(): bool
    {
        return $this->due_at->lte(now());
    }
}
