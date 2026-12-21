<?php

namespace App\Features\Payroll\Requests;

use App\Features\Payroll\Models\PayrollRun;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePayrollAdjustmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $run = $this->route('payrollRun');

        return $run instanceof PayrollRun && ($this->user()?->can('calculate', $run) ?? false);
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'kind' => ['required', Rule::in(['earning', 'deduction'])],
            'code' => ['required', 'string', 'max:50', 'regex:/^[A-Za-z0-9_-]+$/D'],
            'description' => ['required', 'string', 'max:255'],
            'amount' => ['required', 'regex:/^\d{1,8}(?:\.\d{1,2})?$/D', 'numeric', 'min:0.01'],
        ];
    }
}
