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
import type { ApprovalOption } from '@/types';

type ApproverDraft = {
    approver_type: string;
    user_id: string;
    role_name: string;
};

type StepDraft = {
    name: string;
    completion_rule: string;
    deadline_hours: string;
    escalate_to_role: string;
    required_permission: string;
    prevent_self_approval: boolean;
    condition_field: string;
    condition_operator: string;
    condition_value: string;
    approvers: ApproverDraft[];
};

type Props = {
    action: {
        action: string;
        method: 'get' | 'post' | 'put' | 'patch' | 'delete';
    };
    requestTypes: ApprovalOption[];
    completionRules: ApprovalOption[];
    approverTypes: ApprovalOption[];
    operators: ApprovalOption[];
    roles: ApprovalOption[];
    permissions: string[];
    departments: Array<{ id: number; name: string; code: string }>;
    users: Array<{ id: number; name: string; email: string }>;
    submitLabel: string;
    workflow?: {
        name: string;
        code?: string;
        description: string | null;
        request_type?: string;
        department_id?: number | null;
        prevent_self_approval: boolean;
        require_separation_of_duties: boolean;
        steps: Array<{
            name: string;
            completion_rule: string;
            deadline_hours: number | null;
            escalate_to_role: string | null;
            required_permission: string | null;
            prevent_self_approval: boolean;
            conditions: Array<{
                field: string;
                operator: string;
                value: string | number;
            }> | null;
            approvers: Array<{
                approver_type: string;
                user_id: number | null;
                role_name: string | null;
            }>;
        }>;
    };
    lockIdentity?: boolean;
};

const emptyApprover = (): ApproverDraft => ({
    approver_type: 'department_manager',
    user_id: '',
    role_name: '',
});

const emptyStep = (): StepDraft => ({
    name: '',
    completion_rule: 'any',
    deadline_hours: '48',
    escalate_to_role: '',
    required_permission: 'approvals.approve',
    prevent_self_approval: true,
    condition_field: '',
    condition_operator: 'gte',
    condition_value: '',
    approvers: [emptyApprover()],
});

export function WorkflowForm({
    action,
    requestTypes,
    completionRules,
    approverTypes,
    operators,
    roles,
    permissions,
    departments,
    users,
    submitLabel,
    workflow,
    lockIdentity = false,
}: Props) {
    const [requestType, setRequestType] = useState(
        workflow?.request_type ?? requestTypes[0]?.value ?? 'leave',
    );
    const [departmentId, setDepartmentId] = useState(
        workflow?.department_id?.toString() ?? 'none',
    );
    const [preventSelfApproval, setPreventSelfApproval] = useState(
        workflow?.prevent_self_approval ?? true,
    );
    const [separationOfDuties, setSeparationOfDuties] = useState(
        workflow?.require_separation_of_duties ?? false,
    );
    const [steps, setSteps] = useState<StepDraft[]>(
        workflow?.steps.map((step) => ({
            name: step.name,
            completion_rule: step.completion_rule,
            deadline_hours: step.deadline_hours?.toString() ?? '',
            escalate_to_role: step.escalate_to_role ?? '',
            required_permission:
                step.required_permission ?? 'approvals.approve',
            prevent_self_approval: step.prevent_self_approval,
            condition_field: step.conditions?.[0]?.field ?? '',
            condition_operator: step.conditions?.[0]?.operator ?? 'gte',
            condition_value: step.conditions?.[0]?.value?.toString() ?? '',
            approvers: step.approvers.map((approver) => ({
                approver_type: approver.approver_type,
                user_id: approver.user_id?.toString() ?? '',
                role_name: approver.role_name ?? '',
            })),
        })) ?? [emptyStep()],
    );

    const updateStep = (index: number, patch: Partial<StepDraft>) => {
        setSteps((current) =>
            current.map((step, stepIndex) =>
                stepIndex === index ? { ...step, ...patch } : step,
            ),
        );
    };

    return (
        <Form {...action} className="space-y-6">
            {({ errors, processing }) => (
                <>
                    {!lockIdentity && (
                        <>
                            <input
                                type="hidden"
                                name="request_type"
                                value={requestType}
                            />
                            <input
                                type="hidden"
                                name="department_id"
                                value={
                                    departmentId === 'none' ? '' : departmentId
                                }
                            />
                        </>
                    )}
                    <input
                        type="hidden"
                        name="prevent_self_approval"
                        value={preventSelfApproval ? '1' : '0'}
                    />
                    <input
                        type="hidden"
                        name="require_separation_of_duties"
                        value={separationOfDuties ? '1' : '0'}
                    />

                    {steps.map((step, stepIndex) => (
                        <div key={stepIndex}>
                            <input
                                type="hidden"
                                name={`steps[${stepIndex}][name]`}
                                value={step.name}
                            />
                            <input
                                type="hidden"
                                name={`steps[${stepIndex}][completion_rule]`}
                                value={step.completion_rule}
                            />
                            <input
                                type="hidden"
                                name={`steps[${stepIndex}][deadline_hours]`}
                                value={step.deadline_hours}
                            />
                            <input
                                type="hidden"
                                name={`steps[${stepIndex}][escalate_to_role]`}
                                value={step.escalate_to_role}
                            />
                            <input
                                type="hidden"
                                name={`steps[${stepIndex}][required_permission]`}
                                value={step.required_permission}
                            />
                            <input
                                type="hidden"
                                name={`steps[${stepIndex}][prevent_self_approval]`}
                                value={step.prevent_self_approval ? '1' : '0'}
                            />
                            {step.condition_field !== '' &&
                                step.condition_value !== '' && (
                                    <>
                                        <input
                                            type="hidden"
                                            name={`steps[${stepIndex}][conditions][0][field]`}
                                            value={step.condition_field}
                                        />
                                        <input
                                            type="hidden"
                                            name={`steps[${stepIndex}][conditions][0][operator]`}
                                            value={step.condition_operator}
                                        />
                                        <input
                                            type="hidden"
                                            name={`steps[${stepIndex}][conditions][0][value]`}
                                            value={step.condition_value}
                                        />
                                    </>
                                )}
                            {step.approvers.map((approver, approverIndex) => (
                                <div key={approverIndex}>
                                    <input
                                        type="hidden"
                                        name={`steps[${stepIndex}][approvers][${approverIndex}][approver_type]`}
                                        value={approver.approver_type}
                                    />
                                    <input
                                        type="hidden"
                                        name={`steps[${stepIndex}][approvers][${approverIndex}][user_id]`}
                                        value={approver.user_id}
                                    />
                                    <input
                                        type="hidden"
                                        name={`steps[${stepIndex}][approvers][${approverIndex}][role_name]`}
                                        value={approver.role_name}
                                    />
                                </div>
                            ))}
                        </div>
                    ))}

                    <div className="grid max-w-xl gap-4">
                        <div className="grid gap-2">
                            <Label htmlFor="name">Name</Label>
                            <Input
                                id="name"
                                name="name"
                                defaultValue={workflow?.name}
                                required
                            />
                            <InputError message={errors.name} />
                        </div>
                        {!lockIdentity && (
                            <div className="grid gap-2">
                                <Label htmlFor="code">Code</Label>
                                <Input
                                    id="code"
                                    name="code"
                                    defaultValue={workflow?.code}
                                    required
                                />
                                <InputError message={errors.code} />
                            </div>
                        )}
                        <div className="grid gap-2">
                            <Label htmlFor="description">Description</Label>
                            <textarea
                                id="description"
                                name="description"
                                defaultValue={workflow?.description ?? ''}
                                className="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                            />
                        </div>
                        {!lockIdentity && (
                            <>
                                <div className="grid gap-2">
                                    <Label>Request type</Label>
                                    <Select
                                        value={requestType}
                                        onValueChange={setRequestType}
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {requestTypes.map((type) => (
                                                <SelectItem
                                                    key={type.value}
                                                    value={type.value}
                                                >
                                                    {type.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="grid gap-2">
                                    <Label>Department</Label>
                                    <Select
                                        value={departmentId}
                                        onValueChange={setDepartmentId}
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            <SelectItem value="none">
                                                Company-wide
                                            </SelectItem>
                                            {departments.map((department) => (
                                                <SelectItem
                                                    key={department.id}
                                                    value={department.id.toString()}
                                                >
                                                    {department.name}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                            </>
                        )}
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={preventSelfApproval}
                                onCheckedChange={(checked) =>
                                    setPreventSelfApproval(checked === true)
                                }
                            />
                            Prevent self-approval
                        </label>
                        <label className="flex items-center gap-2 text-sm">
                            <Checkbox
                                checked={separationOfDuties}
                                onCheckedChange={(checked) =>
                                    setSeparationOfDuties(checked === true)
                                }
                            />
                            Require separation of duties
                        </label>
                    </div>

                    <div className="space-y-4">
                        {steps.map((step, stepIndex) => (
                            <div
                                key={stepIndex}
                                className="space-y-4 rounded-xl border p-4"
                            >
                                <div className="flex items-center justify-between">
                                    <p className="font-medium">
                                        Step {stepIndex + 1}
                                    </p>
                                    {steps.length > 1 && (
                                        <Button
                                            type="button"
                                            variant="ghost"
                                            size="sm"
                                            onClick={() =>
                                                setSteps((current) =>
                                                    current.filter(
                                                        (_, index) =>
                                                            index !== stepIndex,
                                                    ),
                                                )
                                            }
                                        >
                                            Remove
                                        </Button>
                                    )}
                                </div>
                                <div className="grid gap-2">
                                    <Label>Step name</Label>
                                    <Input
                                        value={step.name}
                                        onChange={(event) =>
                                            updateStep(stepIndex, {
                                                name: event.target.value,
                                            })
                                        }
                                        required
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label>Completion rule</Label>
                                    <Select
                                        value={step.completion_rule}
                                        onValueChange={(value) =>
                                            updateStep(stepIndex, {
                                                completion_rule: value,
                                            })
                                        }
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {completionRules.map((rule) => (
                                                <SelectItem
                                                    key={rule.value}
                                                    value={rule.value}
                                                >
                                                    {rule.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                </div>
                                <div className="grid gap-4 md:grid-cols-3">
                                    <Input
                                        placeholder="Amount field"
                                        value={step.condition_field}
                                        onChange={(event) =>
                                            updateStep(stepIndex, {
                                                condition_field:
                                                    event.target.value,
                                            })
                                        }
                                    />
                                    <Select
                                        value={step.condition_operator}
                                        onValueChange={(value) =>
                                            updateStep(stepIndex, {
                                                condition_operator: value,
                                            })
                                        }
                                    >
                                        <SelectTrigger>
                                            <SelectValue />
                                        </SelectTrigger>
                                        <SelectContent>
                                            {operators.map((operator) => (
                                                <SelectItem
                                                    key={operator.value}
                                                    value={operator.value}
                                                >
                                                    {operator.label}
                                                </SelectItem>
                                            ))}
                                        </SelectContent>
                                    </Select>
                                    <Input
                                        placeholder="Threshold"
                                        value={step.condition_value}
                                        onChange={(event) =>
                                            updateStep(stepIndex, {
                                                condition_value:
                                                    event.target.value,
                                            })
                                        }
                                    />
                                </div>
                                {step.approvers.map(
                                    (approver, approverIndex) => (
                                        <div
                                            key={approverIndex}
                                            className="grid gap-3 md:grid-cols-3"
                                        >
                                            <Select
                                                value={approver.approver_type}
                                                onValueChange={(value) =>
                                                    updateStep(stepIndex, {
                                                        approvers:
                                                            step.approvers.map(
                                                                (
                                                                    current,
                                                                    index,
                                                                ) =>
                                                                    index ===
                                                                    approverIndex
                                                                        ? {
                                                                              ...current,
                                                                              approver_type:
                                                                                  value,
                                                                          }
                                                                        : current,
                                                            ),
                                                    })
                                                }
                                            >
                                                <SelectTrigger>
                                                    <SelectValue />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    {approverTypes.map(
                                                        (type) => (
                                                            <SelectItem
                                                                key={type.value}
                                                                value={
                                                                    type.value
                                                                }
                                                            >
                                                                {type.label}
                                                            </SelectItem>
                                                        ),
                                                    )}
                                                </SelectContent>
                                            </Select>
                                            <Select
                                                value={
                                                    approver.role_name || 'none'
                                                }
                                                onValueChange={(value) =>
                                                    updateStep(stepIndex, {
                                                        approvers:
                                                            step.approvers.map(
                                                                (
                                                                    current,
                                                                    index,
                                                                ) =>
                                                                    index ===
                                                                    approverIndex
                                                                        ? {
                                                                              ...current,
                                                                              role_name:
                                                                                  value ===
                                                                                  'none'
                                                                                      ? ''
                                                                                      : value,
                                                                          }
                                                                        : current,
                                                            ),
                                                    })
                                                }
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="Role" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="none">
                                                        No role
                                                    </SelectItem>
                                                    {roles.map((role) => (
                                                        <SelectItem
                                                            key={role.value}
                                                            value={role.value}
                                                        >
                                                            {role.label}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                            <Select
                                                value={
                                                    approver.user_id || 'none'
                                                }
                                                onValueChange={(value) =>
                                                    updateStep(stepIndex, {
                                                        approvers:
                                                            step.approvers.map(
                                                                (
                                                                    current,
                                                                    index,
                                                                ) =>
                                                                    index ===
                                                                    approverIndex
                                                                        ? {
                                                                              ...current,
                                                                              user_id:
                                                                                  value ===
                                                                                  'none'
                                                                                      ? ''
                                                                                      : value,
                                                                          }
                                                                        : current,
                                                            ),
                                                    })
                                                }
                                            >
                                                <SelectTrigger>
                                                    <SelectValue placeholder="User" />
                                                </SelectTrigger>
                                                <SelectContent>
                                                    <SelectItem value="none">
                                                        No user
                                                    </SelectItem>
                                                    {users.map((user) => (
                                                        <SelectItem
                                                            key={user.id}
                                                            value={user.id.toString()}
                                                        >
                                                            {user.name}
                                                        </SelectItem>
                                                    ))}
                                                </SelectContent>
                                            </Select>
                                        </div>
                                    ),
                                )}
                                <Select
                                    value={step.required_permission}
                                    onValueChange={(value) =>
                                        updateStep(stepIndex, {
                                            required_permission: value,
                                        })
                                    }
                                >
                                    <SelectTrigger>
                                        <SelectValue />
                                    </SelectTrigger>
                                    <SelectContent>
                                        {permissions.map((permission) => (
                                            <SelectItem
                                                key={permission}
                                                value={permission}
                                            >
                                                {permission}
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                            </div>
                        ))}
                        <Button
                            type="button"
                            variant="outline"
                            onClick={() =>
                                setSteps((current) => [...current, emptyStep()])
                            }
                        >
                            Add step
                        </Button>
                    </div>

                    <InputError message={errors.steps} />
                    <Button type="submit" disabled={processing}>
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
