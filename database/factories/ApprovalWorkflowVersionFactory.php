<?php

namespace Database\Factories;

use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Shared\Enums\ApprovalVersionStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ApprovalWorkflowVersion>
 */
class ApprovalWorkflowVersionFactory extends Factory
{
    protected $model = ApprovalWorkflowVersion::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'approval_workflow_id' => ApprovalWorkflow::factory(),
            'version' => 1,
            'status' => ApprovalVersionStatus::Draft,
            'published_at' => null,
            'published_by' => null,
            'notes' => null,
        ];
    }

    public function published(): static
    {
        return $this->state(fn (array $attributes): array => [
            'status' => ApprovalVersionStatus::Published,
            'published_at' => now(),
        ]);
    }
}
