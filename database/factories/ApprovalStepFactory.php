<?php

namespace Database\Factories;

use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Shared\Enums\ApprovalCompletionRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalStep>
 */
class ApprovalStepFactory extends Factory
{
    protected $model = ApprovalStep::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_workflow_version_id' => ApprovalWorkflowVersion::factory(),
            'name' => 'Department manager review',
            'position' => 1,
            'completion_rule' => ApprovalCompletionRule::Any,
            'conditions' => null,
            'deadline_hours' => 48,
            'escalate_to_role' => null,
            'required_permission' => 'approvals.approve',
            'prevent_self_approval' => true,
        ];
    }
}
