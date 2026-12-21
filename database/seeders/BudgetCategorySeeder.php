<?php

namespace Database\Seeders;

use App\Models\BudgetCategory;
use Illuminate\Database\Seeder;

class BudgetCategorySeeder extends Seeder
{
    public function run(): void
    {
        $presets = [
            ['name' => 'Kebutuhan Pokok', 'kind' => 'needs', 'icon' => 'House', 'color' => '#35a994'],
            ['name' => 'Keinginan', 'kind' => 'wants', 'icon' => 'Heart', 'color' => '#9270df'],
            ['name' => 'Tabungan', 'kind' => 'savings', 'icon' => 'PiggyBank', 'color' => '#6488ed'],
            ['name' => 'Dana Cadangan', 'kind' => 'reserve', 'icon' => 'Shield', 'color' => '#e6a04e'],
        ];

        foreach ($presets as $preset) {
            BudgetCategory::firstOrCreate(
                ['user_id' => null, 'kind' => $preset['kind'], 'name' => $preset['name']],
                ['icon' => $preset['icon'], 'color' => $preset['color'], 'is_active' => true]
            );
        }
    }
}
