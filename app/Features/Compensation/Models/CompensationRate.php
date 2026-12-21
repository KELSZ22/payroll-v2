<?php

namespace App\Features\Compensation\Models;

use App\Features\Employees\Models\Employee;
use Database\Factories\CompensationRateFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int $employee_id
 * @property Carbon $effective_on
 * @property string $currency
 * @property int $hourly_rate_minor
 * @property int $overtime_multiplier_bps
 * @property string $status
 * @property string $reason
 * @property int $created_by
 * @property int|null $approved_by
 * @property-read Employee $employee
 */
#[Fillable(['employee_id', 'effective_on', 'currency', 'hourly_rate_minor', 'overtime_multiplier_bps', 'status', 'reason', 'created_by', 'approved_by', 'approved_at'])]
class CompensationRate extends Model
{
    /** @use HasFactory<CompensationRateFactory> */
    use HasFactory;

    protected static function newFactory(): CompensationRateFactory
    {
        return CompensationRateFactory::new();
    }

    protected static function booted(): void
    {
        static::updating(function (self $rate): void {
            if ($rate->getOriginal('status') === 'approved') {
                throw new \RuntimeException('Approved compensation rates are immutable. Create a new effective-dated rate.');
            }
        });
        static::deleting(function (): void {
            throw new \RuntimeException('Compensation history must be preserved.');
        });
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [
            'effective_on' => 'date',
            'hourly_rate_minor' => 'integer',
            'overtime_multiplier_bps' => 'integer',
            'approved_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class, 'employee_id');
    }
}
