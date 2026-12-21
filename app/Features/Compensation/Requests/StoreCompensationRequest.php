<?php

namespace App\Features\Compensation\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCompensationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can($this->route('compensationRate') === null ? 'compensation.create' : 'compensation.update') ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'employee_id' => ['required', 'integer', Rule::exists('employees', 'id')],
            'effective_on' => ['required', 'date_format:Y-m-d'],
            'currency' => ['required', 'string', 'regex:/^[A-Z]{3}$/D'],
            'hourly_rate' => ['required', 'regex:/^\d{1,6}(?:\.\d{1,2})?$/D', 'numeric', 'min:0.01', 'max:100000'],
            'overtime_multiplier_bps' => ['required', 'integer', 'min:10000', 'max:50000'],
            'reason' => ['required', 'string', 'max:255'],
        ];
    }
}
