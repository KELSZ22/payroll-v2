<?php

namespace App\Features\AccessControl\Models;

use App\Shared\Support\PermissionCatalog;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Spatie\Permission\Models\Role as SpatieRole;

/**
 * @property-read RoleHierarchyRule|null $hierarchyRule
 */
class Role extends SpatieRole
{
    /**
     * @return HasOne<RoleHierarchyRule, $this>
     */
    public function hierarchyRule(): HasOne
    {
        return $this->hasOne(RoleHierarchyRule::class);
    }

    public function isSystem(): bool
    {
        return in_array($this->name, PermissionCatalog::protectedRoleNames(), true);
    }
}
