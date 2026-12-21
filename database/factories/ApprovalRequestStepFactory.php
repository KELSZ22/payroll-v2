<?php

namespace Database\Factories;

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalRequestStep;
use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalStepStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalRequestStep>
 */
class ApprovalRequestStepFactory extends Factory
{
    protected $model = ApprovalRequestStep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_request_id' => ApprovalRequest::factory(),
            'approval_step_id' => null,
            'name' => 'Department manager review',
            'position' => 1,
            'completion_rule' => ApprovalCompletionRule::Any,
            'conditions' => null,
            'deadline_hours' => 48,
            'escalate_to_role' => null,
            'required_permission' => 'approvals.approve',
            'prevent_self_approval' => true,
            'resolved_approvers' => [],
            'status' => ApprovalStepStatus::Pending,
            'due_at' => now()->addDays(2),
            'started_at' => now(),
            'completed_at' => null,
            'escalated_at' => null,
        ];
    }
}
