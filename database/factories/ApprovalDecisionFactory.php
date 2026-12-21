<?php

namespace Database\Factories;

use App\Features\Approvals\Models\ApprovalDecision;
use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Approvals\Models\ApprovalRequestStep;
use App\Models\User;
use App\Shared\Enums\ApprovalDecisionType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalDecision>
 */
class ApprovalDecisionFactory extends Factory
{
    protected $model = ApprovalDecision::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_request_id' => ApprovalRequest::factory(),
            'approval_request_step_id' => ApprovalRequestStep::factory(),
            'actor_id' => User::factory(),
            'on_behalf_of_id' => null,
            'decision' => ApprovalDecisionType::Approved,
            'comment' => null,
            'idempotency_key' => null,
        ];
    }
}
