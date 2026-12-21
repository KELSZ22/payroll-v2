<?php

namespace App\Features\Payroll\Models;

use App\Features\Approvals\Models\ApprovalRequest;
use App\Features\Departments\Models\Department;
use Database\Factories\PayrollRunFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * @property int $id
 * @property string $name
 * @property int $department_id
 * @property Carbon $period_start
 * @property Carbon $period_end
 * @property string $currency
 * @property string $status
 * @property string|null $calculation_version
 * @property int|null $calculated_by
 * @property int $prepared_by
 * @property int|null $submitted_by
 * @property int|null $approval_request_id
 * @property int $gross_minor
 * @property int $deductions_minor
 * @property int $net_minor
 * @property Carbon|null $released_at
 * @property-read Department $department
 * @property-read ApprovalRequest|null $approvalRequest
 */
#[Fillable(['name', 'department_id', 'period_start', 'period_end', 'currency', 'status', 'calculation_version', 'prepared_by', 'submitted_by', 'approval_request_id', 'gross_minor', 'deductions_minor', 'net_minor', 'released_at', 'calculated_by', 'calculated_at', 'finalized_at', 'finalized_by', 'released_by'])]
class PayrollRun extends Model
{
    /** @use HasFactory<PayrollRunFactory> */
    use HasFactory;

    protected static function newFactory(): PayrollRunFactory
    {
        return PayrollRunFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'period_start' => 'date',
            'period_end' => 'date',
            'gross_minor' => 'integer',
            'deductions_minor' => 'integer',
            'net_minor' => 'integer',
            'calculated_at' => 'datetime',
            'finalized_at' => 'datetime',
            'released_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Department, $this> */
    public function department(): BelongsTo
    {
        return $this->belongsTo(Department::class, 'department_id');
    }

    /** @return BelongsTo<ApprovalRequest, $this> */
    public function approvalRequest(): BelongsTo
    {
        return $this->belongsTo(ApprovalRequest::class, 'approval_request_id');
    }

    /** @return HasMany<PayrollEntry, $this> */
    public function entries(): HasMany
    {
        return $this->hasMany(PayrollEntry::class);
    }

    /** @return HasMany<PayrollAdjustment, $this> */
    public function adjustments(): HasMany
    {
        return $this->hasMany(PayrollAdjustment::class);
    }

    /** @return Collection<int, ApprovalRequest> */
    public function approvalAttempts(): Collection
    {
        $attempts = collect();
        $request = $this->approvalRequest;
        while ($request !== null && ! $attempts->contains('id', $request->id)) {
            $attempts->push($request);
            $request = $request->resubmitted_from_id === null ? null : ApprovalRequest::query()->find($request->resubmitted_from_id);
        }

        return $attempts;
    }
}
