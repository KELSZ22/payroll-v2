<?php

namespace App\Features\Employees\Models;

use App\Models\User;
use Database\Factories\EmploymentHistoryFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use RuntimeException;

/**
 * @property int $id
 * @property string $event
 * @property Carbon $effective_on
 * @property array<string, mixed> $profile
 */
#[Fillable(['employee_id', 'actor_id', 'event', 'effective_on', 'profile'])]
class EmploymentHistory extends Model
{
    /** @use HasFactory<EmploymentHistoryFactory> */
    use HasFactory;

    public const UPDATED_AT = null;

    protected static function newFactory(): EmploymentHistoryFactory
    {
        return EmploymentHistoryFactory::new();
    }

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['effective_on' => 'date', 'profile' => 'array'];
    }

    protected static function booted(): void
    {
        static::updating(function (): void {
            throw new RuntimeException('Employment history is append-only.');
        });
        static::deleting(function (): void {
            throw new RuntimeException('Employment history is append-only.');
        });
    }

    /** @return BelongsTo<Employee, $this> */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class);
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_id');
    }
}
