<?php

namespace Database\Seeders;

use App\Features\Departments\Models\Department;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Database\Seeder;

class DepartmentSeeder extends Seeder
{
    public function run(): void
    {
        $tree = [
            'HR' => [
                'name' => 'Human Resources',
                'children' => [
                    'HR-REC' => 'Recruitment',
                    'HR-ER' => 'Employee Relations',
                    'HR-OPS' => 'HR Operations',
                ],
            ],
            'FIN' => [
                'name' => 'Finance',
                'children' => [
                    'FIN-ACC' => 'Accounting',
                    'FIN-PAY' => 'Payroll',
                    'FIN-BUD' => 'Budget Management',
                ],
            ],
            'IT' => [
                'name' => 'Information Technology',
                'children' => [
                    'IT-DEV' => [
                        'name' => 'Software Development',
                        'children' => [
                            'IT-FE' => 'Frontend Team',
                            'IT-BE' => 'Backend Team',
                        ],
                    ],
                    'IT-SUP' => 'IT Support',
                    'IT-INF' => 'Infrastructure',
                ],
            ],
            'SAL' => [
                'name' => 'Sales',
                'children' => [
                    'SAL-OPS' => 'Sales Operations',
                    'SAL-ACC' => 'Customer Accounts',
                ],
            ],
            'OPS' => [
                'name' => 'Operations',
                'children' => [
                    'OPS-LOG' => 'Logistics',
                    'OPS-ADM' => 'Administration',
                ],
            ],
        ];

        $this->seedLevel($tree, null, 0, '/');
    }

    /**
     * @param  array<string, mixed>  $nodes
     */
    private function seedLevel(array $nodes, ?Department $parent, int $depth, string $parentPath): void
    {
        $sort = 0;

        foreach ($nodes as $code => $node) {
            $name = is_array($node) ? $node['name'] : $node;
            $children = is_array($node) ? ($node['children'] ?? []) : [];

            $department = Department::query()->updateOrCreate(
                ['code' => $code],
                [
                    'parent_id' => $parent?->id,
                    'name' => $name,
                    'status' => DepartmentStatus::Active,
                    'requires_payroll_approval' => true,
                    'depth' => $depth,
                    'path' => $parentPath,
                    'sort_order' => $sort++,
                    'archived_at' => null,
                ],
            );

            $department->forceFill([
                'path' => $parentPath.$department->id.'/',
            ])->save();

            if ($children !== []) {
                $this->seedLevel($children, $department, $depth + 1, $department->path);
            }
        }
    }
}
