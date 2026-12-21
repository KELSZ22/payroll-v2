<?php

namespace App\Features\Employees\Requests;

use App\Features\Employees\Models\Employee;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeAssignmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee && $employee->isActive()
            && ($this->user()?->can('update', $employee) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'assignment_type' => ['required', Rule::enum(DepartmentAssignmentType::class)],
            'starts_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'ends_on' => ['nullable', 'date_format:Y-m-d', 'after:starts_on'],
        ];
    }
}
