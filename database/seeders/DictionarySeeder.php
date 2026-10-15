<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Language;
use Illuminate\Database\Seeder;

/**
 * Справочники: языки и категории.
 */
class DictionarySeeder extends Seeder
{
    public function run(): void
    {
        $languages = [
            'en' => 'Английский',
            'de' => 'Немецкий',
            'fr' => 'Французский',
            'es' => 'Испанский',
            'it' => 'Итальянский',
        ];
        foreach ($languages as $code => $name) {
            Language::updateOrCreate(['code' => $code], ['name' => $name]);
        }

        $categories = [
            'Повседневное общение', 'Путешествия', 'Еда и напитки', 'IT и технологии',
            'Работа и бизнес', 'Учёба', 'Природа', 'Здоровье', 'Общая лексика',
        ];
        foreach ($categories as $name) {
            Category::firstOrCreate(['name' => $name]);
        }
    }
}
