<?php

namespace App\Features\Departments\Requests;

use App\Features\Departments\Models\Department;
use App\Shared\Enums\DepartmentStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDepartmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Department::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('departments', 'code')],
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
