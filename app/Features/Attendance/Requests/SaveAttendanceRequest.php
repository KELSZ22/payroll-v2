<?php

namespace App\Features\Attendance\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveAttendanceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->route('attendanceEntry') === null ? 'attendance.create' : 'attendance.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'department_id' => ['required', 'integer', Rule::exists('departments', 'id')],
            'work_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'regular_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'overtime_minutes' => ['required', 'integer', 'min:0', 'max:1440'],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }
}
