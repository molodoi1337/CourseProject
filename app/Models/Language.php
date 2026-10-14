<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Справочник изучаемых языков.
 */
#[Fillable(['code', 'name'])]
class Language extends Model
{
    public function decks(): HasMany
    {
        return $this->hasMany(Deck::class);
    }
}
