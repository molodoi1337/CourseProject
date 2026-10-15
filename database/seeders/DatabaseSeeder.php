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
