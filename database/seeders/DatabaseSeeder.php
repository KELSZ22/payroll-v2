<?php

namespace Database\Seeders;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\SystemRole;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            AccessControlSeeder::class,
            DepartmentSeeder::class,
            EmployeeSeeder::class,
        ]);

        $admin = User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            [
                'name' => 'Test User',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );

        $admin->syncRoles([SystemRole::SystemAdministrator->value]);

        AccessScopeAssignment::query()->firstOrCreate(
            ['user_id' => $admin->id],
            ['scope_type' => AccessScopeType::AllDepartments],
        );
    }
}
