<?php

namespace App\Features\Analytics\Models;

use Database\Factories\PayrollAnomalyReviewFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use RuntimeException;

/**
 * @property int $id
 * @property int $payroll_anomaly_scan_id
 * @property int $reviewed_by
 * @property string $finding_key
 * @property string $decision
 * @property string $note
 * @property-read PayrollAnomalyScan $scan
 */
#[Fillable(['payroll_anomaly_scan_id', 'reviewed_by', 'finding_key', 'decision', 'note'])]
class PayrollAnomalyReview extends Model
{
    /** @use HasFactory<PayrollAnomalyReviewFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function newFactory(): PayrollAnomalyReviewFactory
    {
        return PayrollAnomalyReviewFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return [];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('Insight records are append-only.');
        });
        static::deleting(function (): void {
            throw new RuntimeException('Insight records are append-only.');
        });
    }

    /** @return BelongsTo<PayrollAnomalyScan, $this> */
    public function scan(): BelongsTo
    {
        return $this->belongsTo(PayrollAnomalyScan::class, 'payroll_anomaly_scan_id');
    }
}
