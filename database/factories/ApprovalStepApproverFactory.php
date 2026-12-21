<?php

namespace Database\Factories;

use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalStepApprover;
use App\Shared\Enums\ApprovalApproverType;
use App\Shared\Enums\SystemRole;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalStepApprover>
 */
class ApprovalStepApproverFactory extends Factory
{
    protected $model = ApprovalStepApprover::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_step_id' => ApprovalStep::factory(),
            'approver_type' => ApprovalApproverType::Role,
            'user_id' => null,
            'role_name' => SystemRole::DepartmentManager->value,
        ];
    }
}
