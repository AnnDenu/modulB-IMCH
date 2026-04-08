<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Ingredient;
use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@champ2026'],
            [
                'name' => 'Admin',
                'password' => 'champ2026',
                'role' => 'admin',
            ]
        );

        User::updateOrCreate(
            ['email' => 'user@champ2026'],
            [
                'name' => 'User',
                'password' => 'ChAmp2026!',
                'role' => 'user',
            ]
        );

        foreach (['Супы', 'Десерты', 'Салаты'] as $title) {
            Category::firstOrCreate(['title' => $title]);
        }

        $defaultIngredients = [
            ['title' => 'Соль', 'unit' => 'шт'],
            ['title' => 'Сахар', 'unit' => 'кг'],
            ['title' => 'Мука', 'unit' => 'кг'],
        ];

        foreach ($defaultIngredients as $ingredient) {
            Ingredient::firstOrCreate(['title' => $ingredient['title']], ['unit' => $ingredient['unit']]);
        }
    }
}
