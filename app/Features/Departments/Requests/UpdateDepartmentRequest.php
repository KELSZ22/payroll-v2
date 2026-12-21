<?php

namespace App\Features\Departments\Requests;

use App\Features\Departments\Models\Department;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $department = $this->route('department');

        return $department instanceof Department
            && ($this->user()?->can('update', $department) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $department = $this->route('department');
        $departmentId = $department instanceof Department ? $department->id : null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('departments', 'code')->ignore($departmentId)],
            'parent_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in([DepartmentStatus::Active->value, DepartmentStatus::Inactive->value])],
            'requires_payroll_approval' => ['sometimes', 'boolean'],
            'sort_order' => ['sometimes', 'integer', 'min:0'],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'requires_payroll_approval' => $this->boolean('requires_payroll_approval'),
            'parent_id' => $this->filled('parent_id') ? $this->integer('parent_id') : null,
        ]);
    }
}
