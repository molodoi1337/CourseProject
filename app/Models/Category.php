<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Справочник тематических категорий наборов.
 */
#[Fillable(['name'])]
class Category extends Model
{
    public function decks(): HasMany
    {
        return $this->hasMany(Deck::class);
    }
}
