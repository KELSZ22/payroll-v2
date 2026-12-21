<?php

namespace App\Features\Employees\Requests;

use App\Features\Employees\Models\Employee;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EmployeeTransferRequest extends FormRequest
{
    public function authorize(): bool
    {
        $employee = $this->route('employee');

        return $employee instanceof Employee && ($this->user()?->can('transfer', $employee) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'from_department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'to_department_id' => ['required', 'integer', 'different:from_department_id', Rule::exists('departments', 'id')],
            'effective_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:today'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}
