<?php

namespace Database\Factories;

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Models\User;
use App\Shared\Enums\ApprovalRequestStatus;
use App\Shared\Enums\ApprovalRequestType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalRequest>
 */
class ApprovalRequestFactory extends Factory
{
    protected $model = ApprovalRequest::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_workflow_id' => ApprovalWorkflow::factory(),
            'approval_workflow_version_id' => ApprovalWorkflowVersion::factory(),
            'requester_id' => User::factory(),
            'department_id' => null,
            'resubmitted_from_id' => null,
            'request_type' => ApprovalRequestType::Leave,
            'title' => fake()->sentence(4),
            'summary' => fake()->sentence(),
            'amount' => null,
            'payload' => [],
            'workflow_snapshot' => [],
            'status' => ApprovalRequestStatus::Pending,
            'current_position' => 1,
            'submitted_at' => now(),
            'completed_at' => null,
        ];
    }
}
