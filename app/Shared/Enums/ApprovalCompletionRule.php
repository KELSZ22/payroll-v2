<?php

namespace App\Shared\Enums;

enum ApprovalCompletionRule: string
{
    case Any = 'any';
    case All = 'all';

    public function label(): string
    {
        return match ($this) {
            self::Any => 'Any assigned approver',
            self::All => 'All assigned approvers',
        };
    }
}
