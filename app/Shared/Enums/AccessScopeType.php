<?php

namespace App\Shared\Enums;

enum AccessScopeType: string
{
    case AllDepartments = 'all_departments';
    case AssignedDepartments = 'assigned_departments';
    case AssignedAndDescendants = 'assigned_and_descendants';
    case SpecificDepartments = 'specific_departments';
    case OwnTeam = 'own_team';
    case OwnRecords = 'own_records';

    public function label(): string
    {
        return match ($this) {
            self::AllDepartments => 'All departments',
            self::AssignedDepartments => 'Assigned departments',
            self::AssignedAndDescendants => 'Assigned departments and descendants',
            self::SpecificDepartments => 'Specific departments',
            self::OwnTeam => 'Own team',
            self::OwnRecords => 'Own employee records',
        };
    }

    public function requiresDepartments(): bool
    {
        return match ($this) {
            self::AssignedDepartments, self::AssignedAndDescendants, self::SpecificDepartments => true,
            default => false,
        };
    }
}
