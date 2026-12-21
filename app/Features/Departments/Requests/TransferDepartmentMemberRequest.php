<?php

namespace App\Features\Departments\Requests;

use App\Features\Departments\Models\Department;
use App\Shared\Enums\DepartmentAssignmentType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferDepartmentMemberRequest extends FormRequest
{
    public function authorize(): bool
    {
        $department = $this->route('department');

        return $department instanceof Department
            && ($this->user()?->can('manageMembers', $department) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'to_department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'assignment_type' => ['sometimes', Rule::enum(DepartmentAssignmentType::class)],
            'effective_on' => ['required', 'date'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
