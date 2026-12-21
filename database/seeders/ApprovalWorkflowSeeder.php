<?php

namespace Database\Seeders;

use App\Features\Approvals\Models\ApprovalStep;
use App\Features\Approvals\Models\ApprovalStepApprover;
use App\Features\Approvals\Models\ApprovalWorkflow;
use App\Features\Approvals\Models\ApprovalWorkflowVersion;
use App\Shared\Enums\ApprovalApproverType;
use App\Shared\Enums\ApprovalCompletionRule;
use App\Shared\Enums\ApprovalRequestType;
use App\Shared\Enums\ApprovalVersionStatus;
use App\Shared\Enums\SystemRole;
use Illuminate\Database\Seeder;

class ApprovalWorkflowSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedWorkflow(
            code: 'LEAVE-DEFAULT',
            name: 'Leave request',
            requestType: ApprovalRequestType::Leave,
            preventSelfApproval: true,
            separationOfDuties: false,
            steps: [
                [
                    'name' => 'Team leader review',
                    'approver_type' => ApprovalApproverType::DepartmentSupervisor,
                ],
                [
                    'name' => 'Department manager review',
                    'approver_type' => ApprovalApproverType::DepartmentManager,
                ],
            ],
        );

        $this->seedWorkflow(
            code: 'ATTENDANCE-DEFAULT',
            name: 'Attendance correction',
            requestType: ApprovalRequestType::AttendanceCorrection,
            preventSelfApproval: true,
            separationOfDuties: false,
            steps: [
                [
                    'name' => 'Team leader review',
                    'approver_type' => ApprovalApproverType::DepartmentSupervisor,
                ],
                [
                    'name' => 'Department manager review',
                    'approver_type' => ApprovalApproverType::DepartmentManager,
                ],
            ],
        );

        $this->seedWorkflow(
            code: 'PAYROLL-DEFAULT',
            name: 'Payroll run approval',
            requestType: ApprovalRequestType::PayrollRun,
            preventSelfApproval: true,
            separationOfDuties: true,
            steps: [
                [
                    'name' => 'Department manager review',
                    'approver_type' => ApprovalApproverType::DepartmentManager,
                    'required_permission' => 'approvals.approve',
                ],
                [
                    'name' => 'HR manager review',
                    'approver_type' => ApprovalApproverType::Role,
                    'role_name' => SystemRole::HrManager->value,
                    'required_permission' => 'approvals.approve',
                ],
                [
                    'name' => 'Payroll manager approval',
                    'approver_type' => ApprovalApproverType::Role,
                    'role_name' => SystemRole::PayrollManager->value,
                    'required_permission' => 'payroll.approve',
                ],
                [
                    'name' => 'Payroll release',
                    'approver_type' => ApprovalApproverType::Role,
                    'role_name' => SystemRole::FinanceDirector->value,
                    'required_permission' => 'payroll.release',
                ],
            ],
        );
    }

    /**
     * @param  list<array<string, mixed>>  $steps
     */
    private function seedWorkflow(
        string $code,
        string $name,
        ApprovalRequestType $requestType,
        bool $preventSelfApproval,
        bool $separationOfDuties,
        array $steps,
    ): void {
        $workflow = ApprovalWorkflow::query()->updateOrCreate(
            ['code' => $code],
            [
                'name' => $name,
                'request_type' => $requestType,
                'department_id' => null,
                'prevent_self_approval' => $preventSelfApproval,
                'require_separation_of_duties' => $separationOfDuties,
                'is_active' => true,
            ],
        );

        $version = ApprovalWorkflowVersion::query()->firstOrCreate(
            [
                'approval_workflow_id' => $workflow->id,
                'version' => 1,
            ],
            [
                'status' => ApprovalVersionStatus::Published,
                'published_at' => now(),
            ],
        );

        if ($version->steps()->exists()) {
            return;
        }

        foreach ($steps as $index => $stepData) {
            $step = ApprovalStep::query()->create([
                'approval_workflow_version_id' => $version->id,
                'name' => $stepData['name'],
                'position' => $index + 1,
                'completion_rule' => ApprovalCompletionRule::Any,
                'deadline_hours' => 48,
                'escalate_to_role' => SystemRole::HrDirector->value,
                'required_permission' => $stepData['required_permission'] ?? 'approvals.approve',
                'prevent_self_approval' => true,
            ]);

            ApprovalStepApprover::query()->create([
                'approval_step_id' => $step->id,
                'approver_type' => $stepData['approver_type'],
                'role_name' => $stepData['role_name'] ?? null,
            ]);
        }
    }
}
