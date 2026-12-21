<?php

namespace Database\Factories;

use App\Features\Attendance\Models\AttendanceEntry;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<AttendanceEntry> */
class AttendanceEntryFactory extends Factory
{
    protected $model = AttendanceEntry::class;

    /** @return array<string, mixed> */
    public function definition(): array
    {
        return [
            'employee_id' => EmployeeFactory::new(),
            'department_id' => DepartmentFactory::new(),
            'work_date' => today()->toDateString(),
            'regular_minutes' => 480,
            'overtime_minutes' => 0,
            'status' => 'pending',
            'recorded_by' => UserFactory::new(),
        ];
    }

    public function approved(): static
    {
        return $this->state(fn (): array => ['status' => 'approved', 'approved_by' => UserFactory::new(), 'approved_at' => now()]);
    }
}
