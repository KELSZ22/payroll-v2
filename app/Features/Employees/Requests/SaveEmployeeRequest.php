<?php

namespace App\Features\Employees\Requests;

use App\Features\Employees\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEmployeeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee
            ? ($this->user()?->can('update', $employee) ?? false)
            : ($this->user()?->can('create', Employee::class) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        $employee = $this->route('employee');
        $id = $employee instanceof Employee ? $employee->id : null;

        return [
            'employee_number' => ['required', 'string', 'max:255', Rule::unique('employees')->ignore($id)],
            'first_name' => ['required', 'string', 'max:255'],
            'last_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('employees')->ignore($id)],
            'phone' => ['nullable', 'string', 'max:50'],
            'job_title' => ['nullable', 'string', 'max:255'],
            'employment_type' => ['nullable', Rule::in(['regular', 'probationary', 'contract', 'part_time', 'intern'])],
            'status' => ['required', Rule::in(['active', 'inactive'])],
            'hired_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'ended_on' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:hired_on', 'before_or_equal:today', Rule::prohibitedIf($this->input('status') === 'active')],
            'department_id' => [$id === null ? 'required' : 'exclude', 'integer', Rule::exists('departments', 'id')],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}
