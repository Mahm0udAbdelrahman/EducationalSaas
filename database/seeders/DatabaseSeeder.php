<?php

namespace Database\Seeders;

use App\Actions\Tenants\CreateTenant;
use App\Data\NewTenant;
use App\Enums\TenantType;
use App\Models\Admin;
use Illuminate\Database\Seeder;

/**
 * Local demo data: one platform admin, the starting plans and two tenants. Every password is "password".
 *
 * Tenant creation relies on model events to provision databases, so this seeder must keep them enabled.
 */
class DatabaseSeeder extends Seeder
{
    public function run(CreateTenant $createTenant): void
    {
        Admin::factory()->create([
            'name' => 'Platform Admin',
            'email' => 'admin@example.com',
        ]);

        $this->call(PlanSeeder::class);

        $center = $createTenant->handle(new NewTenant(
            id: 'mostkbal',
            name: 'سنتر المستقبل',
            type: TenantType::Center,
            domains: ['mostkbal.localhost'],
            ownerName: 'صاحب سنتر المستقبل',
            ownerPhone: '01000000001',
            ownerEmail: 'owner@mostkbal.test',
            ownerPassword: 'password',
        ));

        $center->run(fn () => $this->call(DemoCenterSeeder::class));

        $createTenant->handle(new NewTenant(
            id: 'mr_ahmed',
            name: 'مستر أحمد',
            type: TenantType::Teacher,
            domains: ['mr-ahmed.localhost'],
            ownerName: 'أحمد محمود',
            ownerPhone: '01000000002',
            ownerEmail: 'ahmed@mr-ahmed.test',
            ownerPassword: 'password',
        ));
    }
}
