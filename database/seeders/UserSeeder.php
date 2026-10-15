<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Учётные записи по умолчанию (логины и пароли указаны в README.md и в разделе 5.1 ПЗ).
 */
class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = Role::idByCode(Role::ADMIN);
        $learner = Role::idByCode(Role::LEARNER);

        // Последнее число — сколько дней назад зарегистрирован пользователь: администратор раньше
        // всех (его наборы опубликованы 90 дней назад), демо-ученик — до начала истории тренировок
        $accounts = [
            ['Администратор', 'admin@lexicon.test', 'admin12345', $admin, false, 120],
            ['Иван Петров', 'student@lexicon.test', 'student12345', $learner, false, 45],
            ['Мария Смирнова', 'maria@lexicon.test', 'maria12345', $learner, false, 75],
            ['Заблокированный пользователь', 'blocked@lexicon.test', 'blocked12345', $learner, true, 20],
        ];

        foreach ($accounts as [$name, $email, $password, $roleId, $blocked, $registeredDaysAgo]) {
            $user = User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'role_id' => $roleId,
                'is_blocked' => $blocked,
                'last_active_at' => now()->subHours(rand(1, 72)),
            ]);
            // Дата регистрации не входит в заполняемые поля модели, поэтому задаётся отдельно
            $user->forceFill(['created_at' => now()->subDays($registeredDaysAgo)])->save();
        }

        // Дополнительные ученики для демонстрации списка пользователей
        User::factory(12)->create();
    }
}
