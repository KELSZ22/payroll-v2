<?php

namespace Database\Seeders;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Features\Departments\Models\Department;
use App\Features\Departments\Models\DepartmentManager;
use App\Models\User;
use App\Shared\Enums\AccessScopeType;
use App\Shared\Enums\DepartmentManagerRole;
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
            ApprovalWorkflowSeeder::class,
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

        $manager = User::query()->firstOrCreate(
            ['email' => 'manager@example.com'],
            [
                'name' => 'Department Manager',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );
        $manager->syncRoles([SystemRole::DepartmentManager->value]);

        $teamLeader = User::query()->firstOrCreate(
            ['email' => 'lead@example.com'],
            [
                'name' => 'Team Leader',
                'password' => 'password',
                'email_verified_at' => now(),
            ],
        );
        $teamLeader->syncRoles([SystemRole::TeamLeader->value]);

        Department::query()->notArchived()->each(function (Department $department) use ($manager, $teamLeader): void {
            DepartmentManager::query()->firstOrCreate(
                [
                    'department_id' => $department->id,
                    'user_id' => $manager->id,
                    'role' => DepartmentManagerRole::Manager,
                    'ends_on' => null,
                ],
                [
                    'is_primary' => true,
                    'starts_on' => now()->toDateString(),
                ],
            );

            DepartmentManager::query()->firstOrCreate(
                [
                    'department_id' => $department->id,
                    'user_id' => $teamLeader->id,
                    'role' => DepartmentManagerRole::Supervisor,
                    'ends_on' => null,
                ],
                [
                    'is_primary' => false,
                    'starts_on' => now()->toDateString(),
                ],
            );
        });
    }
}
