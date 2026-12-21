<?php

namespace App\Features\Analytics\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkforceScenarioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $actor = $this->user();

        return $actor !== null && $actor->can('reports.view') && $actor->can('payroll.view') && $actor->can('payroll.calculate');
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'payroll_run_id' => ['required', 'integer', Rule::exists('payroll_runs', 'id')],
            'headcount_delta' => ['required', 'integer', 'min:-1000', 'max:1000'],
            'rate_change_percent' => ['required', 'integer', 'min:-50', 'max:100'],
            'overtime_change_percent' => ['required', 'integer', 'min:-100', 'max:300'],
        ];
    }
}
