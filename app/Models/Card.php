<?php

namespace App\Models;

use App\Enums\PartOfSpeech;
use Database\Factories\CardFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Карточка: иностранное слово с переводом.
 */
#[Fillable(['word', 'translation', 'transcription', 'part_of_speech', 'example', 'example_translation'])]
class Card extends Model
{
    /** @use HasFactory<CardFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'part_of_speech' => PartOfSpeech::class,
        ];
    }

    public function deck(): BelongsTo
    {
        return $this->belongsTo(Deck::class);
    }

    public function progress(): HasMany
    {
        return $this->hasMany(CardProgress::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }
}
