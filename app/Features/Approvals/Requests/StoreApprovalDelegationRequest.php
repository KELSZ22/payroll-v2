<?php

namespace App\Features\Approvals\Requests;

use App\Features\Approvals\Models\ApprovalDelegation;
use App\Shared\Enums\ApprovalRequestType;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreApprovalDelegationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', ApprovalDelegation::class) ?? false;
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'delegate_id' => ['required', 'integer', Rule::exists('users', 'id'), Rule::notIn([$this->user()?->id])],
            'request_type' => ['nullable', Rule::enum(ApprovalRequestType::class)],
            'department_id' => ['nullable', 'integer', Rule::exists('departments', 'id')],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'reason' => ['nullable', 'string', 'max:255'],
        ];
    }
}
