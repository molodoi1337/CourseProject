<?php

namespace App\Policies;

use App\Models\Deck;
use App\Models\User;

/**
 * Права доступа к наборам слов.
 */
class DeckPolicy
{
    /** Просмотр: публичный набор — всем; закрытый — автору, изучающим и администратору. */
    public function view(?User $user, Deck $deck): bool
    {
        if ($deck->is_public) {
            return true;
        }

        return $user !== null && ($deck->isOwnedBy($user) || $user->isAdmin() || $user->isStudying($deck));
    }

    /** Изменение набора и его слов — только автор. */
    public function update(User $user, Deck $deck): bool
    {
        return $deck->isOwnedBy($user);
    }

    /** Удаление — автор или администратор (модерация каталога). */
    public function delete(User $user, Deck $deck): bool
    {
        return $deck->isOwnedBy($user) || $user->isAdmin();
    }

    /** Добавить набор в изучаемые можно, если он публичный или свой. */
    public function study(User $user, Deck $deck): bool
    {
        return $deck->is_public || $deck->isOwnedBy($user);
    }

    /** Снять с публикации — автор или администратор. */
    public function unpublish(User $user, Deck $deck): bool
    {
        return $deck->isOwnedBy($user) || $user->isAdmin();
    }
}
