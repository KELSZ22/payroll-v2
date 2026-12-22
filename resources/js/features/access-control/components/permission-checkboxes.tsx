import { Checkbox } from '@/components/ui/checkbox';
import { Label } from '@/components/ui/label';
import type { PermissionGroups } from '@/types';

type Props = {
    permissionGroups: PermissionGroups;
    selected: string[];
    grantablePermissions: string[];
    disabled?: boolean;
    onChange: (permissions: string[]) => void;
};

export function PermissionCheckboxes({
    permissionGroups,
    selected,
    grantablePermissions,
    disabled = false,
    onChange,
}: Props) {
    const toggle = (permission: string, checked: boolean) => {
        if (checked) {
            onChange([...selected, permission]);
            return;
        }

        onChange(selected.filter((item) => item !== permission));
    };

    return (
        <div className="space-y-6">
            {Object.entries(permissionGroups).map(([group, permissions]) => (
                <section key={group} className="space-y-3">
                    <h3 className="text-sm font-medium capitalize">{group}</h3>
                    <div className="grid gap-2 md:grid-cols-2">
                        {permissions.map((permission) => {
                            const canGrant =
                                grantablePermissions.includes(permission);
                            const checked = selected.includes(permission);

                            return (
                                <label
                                    key={permission}
                                    className="flex items-center gap-2 text-sm"
                                >
                                    <Checkbox
                                        checked={checked}
                                        disabled={
                                            disabled || (!canGrant && !checked)
                                        }
                                        onCheckedChange={(value) =>
                                            toggle(permission, value === true)
                                        }
                                    />
                                    <Label className="font-normal">
                                        {permission}
                                    </Label>
                                </label>
                            );
                        })}
                    </div>
                </section>
            ))}
        </div>
    );
}
