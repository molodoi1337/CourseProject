<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\WithoutTimestamps;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Роль пользователя. Гость — это неавторизованный посетитель, поэтому в таблице его нет.
 */
#[Fillable(['code', 'name'])]
#[WithoutTimestamps]
class Role extends Model
{
    public const LEARNER = 'learner';

    public const ADMIN = 'admin';

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public static function idByCode(string $code): int
    {
        return static::where('code', $code)->value('id');
    }
}
