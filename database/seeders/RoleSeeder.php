<?php

namespace Database\Seeders;

use App\Models\Role;
use Illuminate\Database\Seeder;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        Role::updateOrCreate(['code' => Role::LEARNER], ['name' => 'Ученик']);
        Role::updateOrCreate(['code' => Role::ADMIN], ['name' => 'Администратор']);
    }
}
