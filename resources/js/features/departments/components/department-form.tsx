import { Form } from '@inertiajs/react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import type { DepartmentFormValues, DepartmentParentOption } from '@/types';

type StatusOption = {
    value: string;
    label: string;
};

type Props = {
    action: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
    parents: DepartmentParentOption[];
    statuses: StatusOption[];
    department?: DepartmentFormValues;
    submitLabel: string;
};

export function DepartmentForm({
    action,
    parents,
    statuses,
    department,
    submitLabel,
}: Props) {
    const [parentId, setParentId] = useState(
        department?.parent_id?.toString() ?? 'none',
    );
    const [status, setStatus] = useState<string>(
        department?.status ?? 'active',
    );
    const [requiresPayrollApproval, setRequiresPayrollApproval] = useState(
        department?.requires_payroll_approval ?? true,
    );

    return (
        <Form {...action} className="form-sheet max-w-xl space-y-6">
            {({ errors, processing }) => (
                <>
                    <input
                        type="hidden"
                        name="parent_id"
                        value={parentId === 'none' ? '' : parentId}
                    />
                    <input type="hidden" name="status" value={status} />
                    <input
                        type="hidden"
                        name="requires_payroll_approval"
                        value={requiresPayrollApproval ? '1' : '0'}
                    />

                    <div className="grid gap-2">
                        <Label htmlFor="name">Name</Label>
                        <Input
                            id="name"
                            name="name"
                            defaultValue={department?.name}
                            required
                        />
                        <InputError message={errors.name} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="code">Code</Label>
                        <Input
                            id="code"
                            name="code"
                            defaultValue={department?.code}
                            required
                        />
                        <InputError message={errors.code} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="description">Description</Label>
                        <textarea
                            id="description"
                            name="description"
                            defaultValue={department?.description ?? ''}
                            className="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        />
                        <InputError message={errors.description} />
                    </div>

                    <div className="grid gap-2">
                        <Label>Parent department</Label>
                        <Select value={parentId} onValueChange={setParentId}>
                            <SelectTrigger>
                                <SelectValue placeholder="No parent" />
                            </SelectTrigger>
                            <SelectContent>
                                <SelectItem value="none">
                                    Company root
                                </SelectItem>
                                {parents.map((parent) => (
                                    <SelectItem
                                        key={parent.id}
                                        value={parent.id.toString()}
                                    >
                                        {'— '.repeat(parent.depth)}
                                        {parent.name} ({parent.code})
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.parent_id} />
                    </div>

                    <div className="grid gap-2">
                        <Label>Status</Label>
                        <Select value={status} onValueChange={setStatus}>
                            <SelectTrigger>
                                <SelectValue />
                            </SelectTrigger>
                            <SelectContent>
                                {statuses.map((option) => (
                                    <SelectItem
                                        key={option.value}
                                        value={option.value}
                                    >
                                        {option.label}
                                    </SelectItem>
                                ))}
                            </SelectContent>
                        </Select>
                        <InputError message={errors.status} />
                    </div>

                    <div className="grid gap-2">
                        <Label htmlFor="sort_order">Sort order</Label>
                        <Input
                            id="sort_order"
                            name="sort_order"
                            type="number"
                            min={0}
                            defaultValue={department?.sort_order ?? 0}
                        />
                        <InputError message={errors.sort_order} />
                    </div>

                    <label className="flex items-center gap-2 text-sm">
                        <Checkbox
                            checked={requiresPayrollApproval}
                            onCheckedChange={(checked) =>
                                setRequiresPayrollApproval(checked === true)
                            }
                        />
                        Requires department payroll approval
                    </label>

                    <Button type="submit" disabled={processing}>
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
