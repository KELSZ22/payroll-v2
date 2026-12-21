<?php

namespace App\Shared\Enums;

enum DepartmentStatus: string
{
    case Active = 'active';
    case Inactive = 'inactive';
    case Archived = 'archived';
}
