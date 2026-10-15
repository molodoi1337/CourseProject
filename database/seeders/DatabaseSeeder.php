<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Заполнение БД начальными и демонстрационными данными.
     */
    public function run(): void
    {
        // Одинаковые демонстрационные данные при каждом запуске: генератор случайных чисел
        // и Faker (имена и адреса учеников) начинают с фиксированного значения
        mt_srand(2026);
        fake()->seed(2026);

        $this->call([
            RoleSeeder::class,
            DictionarySeeder::class,
            UserSeeder::class,
            DeckSeeder::class,
            VocabularySeeder::class,
            DemoProgressSeeder::class,
        ]);
    }
}
