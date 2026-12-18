<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

/**
 * Starting plans for the Egyptian market. Prices and limits are edited later from the admin panel.
 */
class PlanSeeder extends Seeder
{
    public function run(): void
    {
        $plans = [
            ['name' => 'مدرس', 'monthly_price' => 300, 'max_students' => 150, 'max_staff' => 1, 'sort_order' => 1],
            ['name' => 'سنتر صغير', 'monthly_price' => 750, 'max_students' => 500, 'max_staff' => 10, 'sort_order' => 2],
            ['name' => 'سنتر كبير', 'monthly_price' => 1500, 'max_students' => null, 'max_staff' => null, 'sort_order' => 3],
        ];

        foreach ($plans as $plan) {
            Plan::query()->updateOrCreate(['name' => $plan['name']], $plan);
        }
    }
}
