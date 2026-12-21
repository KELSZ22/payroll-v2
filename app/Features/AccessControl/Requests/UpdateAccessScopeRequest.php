<?php

namespace App\Features\AccessControl\Requests;

use App\Features\AccessControl\Models\AccessScopeAssignment;
use App\Shared\Enums\AccessScopeType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateAccessScopeRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('access_scope_assignment');

        return $assignment instanceof AccessScopeAssignment
            && ($this->user()?->can('update', $assignment) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $scopeType = AccessScopeType::tryFrom((string) $this->input('scope_type'));

        return [
            'scope_type' => ['required', Rule::enum(AccessScopeType::class)],
            'department_ids' => [
                Rule::requiredIf(fn (): bool => $scopeType?->requiresDepartments() ?? false),
                'array',
            ],
            'department_ids.*' => ['integer', Rule::exists('departments', 'id')],
            'starts_at' => ['nullable', 'date'],
            'ends_at' => ['nullable', 'date', 'after:starts_at'],
        ];
    }
}
