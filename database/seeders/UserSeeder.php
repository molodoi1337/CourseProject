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

        $accounts = [
            ['Администратор', 'admin@lexicon.test', 'admin12345', $admin, false],
            ['Иван Петров', 'student@lexicon.test', 'student12345', $learner, false],
            ['Мария Смирнова', 'maria@lexicon.test', 'maria12345', $learner, false],
            ['Заблокированный пользователь', 'blocked@lexicon.test', 'blocked12345', $learner, true],
        ];

        foreach ($accounts as [$name, $email, $password, $roleId, $blocked]) {
            User::updateOrCreate(['email' => $email], [
                'name' => $name,
                'password' => $password,
                'role_id' => $roleId,
                'is_blocked' => $blocked,
                'last_active_at' => now()->subHours(rand(1, 72)),
            ]);
        }

        // Дополнительные ученики для демонстрации списка пользователей
        User::factory(12)->create();
    }
}
