<?php

namespace App\Features\Approvals\Requests;

use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Shared\Enums\ApprovalApproverType;
use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalConditionOperator;
use App\Shared\Support\PermissionCatalog;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateApprovalWorkflowRequest extends FormRequest
{
    public function authorize(): bool
    {
        $workflow = $this->route('workflow');

        return $workflow instanceof ApprovalWorkflow
            && ($this->user()?->can('update', $workflow) ?? false);
    }

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'prevent_self_approval' => ['sometimes', 'boolean'],
            'require_separation_of_duties' => ['sometimes', 'boolean'],
            'steps' => ['required', 'array', 'min:1', 'max:30'],
            'steps.*.name' => ['required', 'string', 'max:255'],
            'steps.*.completion_rule' => ['required', Rule::enum(ApprovalCompletionRule::class)],
            'steps.*.deadline_hours' => ['nullable', 'integer', 'min:1', 'max:720'],
            'steps.*.escalate_to_role' => ['nullable', 'string', 'max:255', Rule::exists('roles', 'name')],
            'steps.*.required_permission' => ['nullable', 'string', Rule::in(PermissionCatalog::all())],
            'steps.*.prevent_self_approval' => ['sometimes', 'boolean'],
            'steps.*.conditions' => ['nullable', 'array', 'max:20'],
            'steps.*.conditions.*.field' => ['required_with:steps.*.conditions', 'string', 'max:50'],
            'steps.*.conditions.*.operator' => ['required_with:steps.*.conditions', Rule::enum(ApprovalConditionOperator::class)],
            'steps.*.conditions.*.value' => ['required_with:steps.*.conditions', function (string $attribute, mixed $value, \Closure $fail): void {
                if (! is_scalar($value) || (is_string($value) && mb_strlen($value) > 255)) {
                    $fail('A condition value must be a number, boolean, or text of at most 255 characters.');
                }
            }],
            'steps.*.approvers' => ['required', 'array', 'min:1', 'max:20'],
            'steps.*.approvers.*.approver_type' => ['required', Rule::enum(ApprovalApproverType::class)],
            'steps.*.approvers.*.user_id' => ['required_if:steps.*.approvers.*.approver_type,user', 'nullable', 'integer', Rule::exists('users', 'id')],
            'steps.*.approvers.*.role_name' => ['required_if:steps.*.approvers.*.approver_type,role', 'nullable', 'string', 'max:255', Rule::exists('roles', 'name')],
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'prevent_self_approval' => $this->boolean('prevent_self_approval', true),
            'require_separation_of_duties' => $this->boolean('require_separation_of_duties'),
        ]);
    }
}
