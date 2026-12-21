<?php

namespace App\Shared\Enums;

enum ApprovalConditionOperator: string
{
    case GreaterThanOrEqual = 'gte';
    case GreaterThan = 'gt';
    case LessThanOrEqual = 'lte';
    case LessThan = 'lt';
    case Equal = 'eq';

    public function label(): string
    {
        return match ($this) {
            self::GreaterThanOrEqual => 'Greater than or equal',
            self::GreaterThan => 'Greater than',
            self::LessThanOrEqual => 'Less than or equal',
            self::LessThan => 'Less than',
            self::Equal => 'Equal',
        };
    }
}
