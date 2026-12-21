<?php

namespace App\Features\Analytics\Models;

use App\Features\Payroll\Models\PayrollRun;
use Database\Factories\PayrollAnomalyScanFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use RuntimeException;

/**
 * @property int $id
 * @property int $payroll_run_id
 * @property int $created_by
 * @property string $version
 * @property list<array<string, mixed>> $findings
 * @property array<string, mixed> $rules
 * @property-read PayrollRun $run
 */
#[Fillable(['payroll_run_id', 'created_by', 'version', 'findings', 'rules'])]
class PayrollAnomalyScan extends Model
{
    /** @use HasFactory<PayrollAnomalyScanFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function newFactory(): PayrollAnomalyScanFactory
    {
        return PayrollAnomalyScanFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['findings' => 'array', 'rules' => 'array'];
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

    /** @return BelongsTo<PayrollRun, $this> */
    public function run(): BelongsTo
    {
        return $this->belongsTo(PayrollRun::class, 'payroll_run_id');
    }

    /** @return HasMany<PayrollAnomalyReview, $this> */
    public function reviews(): HasMany
    {
        return $this->hasMany(PayrollAnomalyReview::class);
    }
}
