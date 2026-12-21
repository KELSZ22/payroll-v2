<?php

namespace App\Shared\Enums;

enum DepartmentManagerRole: string
{
    case Manager = 'manager';
    case Supervisor = 'supervisor';

    public function label(): string
    {
        return match ($this) {
            self::Manager => 'Manager',
            self::Supervisor => 'Supervisor',
        };
    }
}
