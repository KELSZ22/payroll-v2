<?php

namespace Database\Factories;

use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Shared\Enums\ApprovalRequestType;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<ApprovalWorkflow>
 */
class ApprovalWorkflowFactory extends Factory
{
    protected $model = ApprovalWorkflow::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $words = fake()->unique()->words(3);
        $name = implode(' ', is_array($words) ? $words : [$words]);

        return [
            'name' => Str::title($name),
            'code' => Str::upper(Str::slug($name, '-')).'-'.fake()->unique()->numerify('##'),
            'request_type' => ApprovalRequestType::Leave,
            'department_id' => null,
            'description' => null,
            'prevent_self_approval' => true,
            'require_separation_of_duties' => false,
            'is_active' => true,
        ];
    }
}
