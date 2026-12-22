import { Form } from '@inertiajs/react';
import {
    ArrowDown,
    ArrowLeft,
    ArrowRight,
    GitBranch,
    Plus,
    Trash2,
} from 'lucide-react';
import { useState } from 'react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Checkbox } from '@/components/ui/checkbox';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { ApprovalOption } from '@/types';

type ApproverDraft = {
    approver_type: string;
    user_id: string;
    role_name: string;
};
type ConditionDraft = {
    field: string;
    operator: string;
    value: string | number | boolean;
};
type StepDraft = {
    name: string;
    completion_rule: string;
    deadline_hours: string;
    escalate_to_role: string;
    required_permission: string;
    prevent_self_approval: boolean;
    conditions: ConditionDraft[];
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
    departments: { id: number; name: string; code: string }[];
    users: { id: number; name: string; email: string }[];
    submitLabel: string;
    workflow?: {
        name: string;
        code?: string;
        description: string | null;
        request_type?: string;
        department_id?: number | null;
        prevent_self_approval: boolean;
        require_separation_of_duties: boolean;
        steps: {
            name: string;
            completion_rule: string;
            deadline_hours: number | null;
            escalate_to_role: string | null;
            required_permission: string | null;
            prevent_self_approval: boolean;
            conditions:
                | {
                      field: string;
                      operator: string;
                      value: string | number | boolean;
                  }[]
                | null;
            approvers: {
                approver_type: string;
                user_id: number | null;
                role_name: string | null;
            }[];
        }[];
    };
    lockIdentity?: boolean;
};
const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm focus-visible:ring-2 focus-visible:ring-ring';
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
    conditions: [],
    approvers: [emptyApprover()],
});

function previewStep(
    step: StepDraft,
    amount: string,
    requestType: string,
    departmentId: string,
): string {
    let unknown = false;
    for (const condition of step.conditions) {
        const actual =
            condition.field === 'amount'
                ? amount
                : condition.field === 'request_type'
                  ? requestType
                  : condition.field === 'department_id'
                    ? departmentId
                    : null;
        if (actual === null || actual === '' || condition.value === '') {
            unknown = true;
            continue;
        }
        const expected =
            typeof condition.value === 'boolean'
                ? condition.value
                    ? '1'
                    : ''
                : String(condition.value);
        const numeric =
            typeof condition.value !== 'boolean' &&
            Number.isFinite(Number(actual)) &&
            Number.isFinite(Number(condition.value));
        const left = Number(actual);
        const right = Number(condition.value);
        const matches =
            condition.operator === 'eq'
                ? numeric
                    ? left === right
                    : actual === expected
                : numeric &&
                  ({
                      gte: left >= right,
                      gt: left > right,
                      lte: left <= right,
                      lt: left < right,
                  }[condition.operator] ??
                      false);
        if (!matches) {
            return 'Skipped for this example';
        }
    }
    return unknown ? 'Needs request data' : 'Runs for this example';
}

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
        workflow?.department_id?.toString() ?? '',
    );
    const [preventSelfApproval, setPreventSelfApproval] = useState(
        workflow?.prevent_self_approval ?? true,
    );
    const [separationOfDuties, setSeparationOfDuties] = useState(
        workflow?.require_separation_of_duties ?? false,
    );
    const [selected, setSelected] = useState(0);
    const [previewAmount, setPreviewAmount] = useState('0');
    const [steps, setSteps] = useState<StepDraft[]>(
        workflow?.steps.map((step) => ({
            name: step.name,
            completion_rule: step.completion_rule,
            deadline_hours: step.deadline_hours?.toString() ?? '',
            escalate_to_role: step.escalate_to_role ?? '',
            required_permission:
                step.required_permission ?? 'approvals.approve',
            prevent_self_approval: step.prevent_self_approval,
            conditions: (step.conditions ?? []).map((condition) => ({
                ...condition,
                value: condition.value,
            })),
            approvers: step.approvers.map((approver) => ({
                approver_type: approver.approver_type,
                user_id: approver.user_id?.toString() ?? '',
                role_name: approver.role_name ?? '',
            })),
        })) ?? [emptyStep()],
    );
    const patch = (index: number, value: Partial<StepDraft>) =>
        setSteps((current) =>
            current.map((step, position) =>
                position === index ? { ...step, ...value } : step,
            ),
        );
    const move = (index: number, delta: number) => {
        const target = index + delta;
        if (target < 0 || target >= steps.length) {
            return;
        }
        setSteps((current) => {
            const reordered = [...current];
            [reordered[index], reordered[target]] = [
                reordered[target],
                reordered[index],
            ];
            return reordered;
        });
        setSelected(target);
    };
    const step = steps[selected];
    return (
        <Form
            {...action}
            className="grid gap-6"
            transform={(data) => ({
                ...data,
                prevent_self_approval: preventSelfApproval,
                require_separation_of_duties: separationOfDuties,
                ...(!lockIdentity
                    ? {
                          request_type: requestType,
                          department_id:
                              departmentId === '' ? null : Number(departmentId),
                      }
                    : {}),
                steps: steps.map((item) => ({
                    ...item,
                    deadline_hours:
                        item.deadline_hours === ''
                            ? null
                            : Number(item.deadline_hours),
                    escalate_to_role: item.escalate_to_role || null,
                    approvers: item.approvers.map((approver) => ({
                        approver_type: approver.approver_type,
                        user_id:
                            approver.approver_type === 'user' &&
                            approver.user_id
                                ? Number(approver.user_id)
                                : null,
                        role_name:
                            approver.approver_type === 'role'
                                ? approver.role_name || null
                                : null,
                    })),
                })),
            })}
        >
            {({ errors, processing }) => (
                <>
                    <div className="form-sheet grid gap-4 sm:grid-cols-2">
                        <h2 className="text-base font-semibold sm:col-span-2">
                            Workflow details
                        </h2>
                        <div className="grid gap-2">
                            <Label htmlFor="workflow-name">Name</Label>
                            <Input
                                id="workflow-name"
                                name="name"
                                defaultValue={workflow?.name}
                                maxLength={255}
                                required
                            />
                        </div>
                        {!lockIdentity && (
                            <div className="grid gap-2">
                                <Label htmlFor="workflow-code">Code</Label>
                                <Input
                                    id="workflow-code"
                                    name="code"
                                    defaultValue={workflow?.code}
                                    maxLength={50}
                                    required
                                />
                            </div>
                        )}
                        <div className="grid gap-2 sm:col-span-2">
                            <Label htmlFor="workflow-description">
                                Description
                            </Label>
                            <Input
                                id="workflow-description"
                                name="description"
                                defaultValue={workflow?.description ?? ''}
                                maxLength={2000}
                            />
                        </div>
                        {!lockIdentity && (
                            <>
                                <div className="grid gap-2">
                                    <Label htmlFor="workflow-type">
                                        Request type
                                    </Label>
                                    <select
                                        id="workflow-type"
                                        className={selectClass}
                                        value={requestType}
                                        onChange={(event) =>
                                            setRequestType(event.target.value)
                                        }
                                    >
                                        {requestTypes.map((type) => (
                                            <option
                                                key={type.value}
                                                value={type.value}
                                            >
                                                {type.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="workflow-department">
                                        Department
                                    </Label>
                                    <select
                                        id="workflow-department"
                                        className={selectClass}
                                        value={departmentId}
                                        onChange={(event) =>
                                            setDepartmentId(event.target.value)
                                        }
                                    >
                                        <option value="">Company-wide</option>
                                        {departments.map((department) => (
                                            <option
                                                key={department.id}
                                                value={department.id}
                                            >
                                                {department.name}
                                            </option>
                                        ))}
                                    </select>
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
                    <section
                        className="grid gap-4 rounded-xl border bg-muted/20 p-4"
                        aria-label="Visual approval workflow"
                    >
                        <div className="flex flex-wrap items-end justify-between gap-4">
                            <div>
                                <h2 className="font-semibold">Approval flow</h2>
                                <p className="text-sm text-muted-foreground">
                                    Select a stage to edit it. Stages run in
                                    order; approvers within a stage follow its
                                    completion rule.
                                </p>
                            </div>
                            <div className="grid w-48 gap-2">
                                <Label htmlFor="preview-amount">
                                    Preview request amount
                                </Label>
                                <Input
                                    id="preview-amount"
                                    type="number"
                                    min={0}
                                    step="0.01"
                                    value={previewAmount}
                                    onChange={(event) =>
                                        setPreviewAmount(event.target.value)
                                    }
                                />
                            </div>
                        </div>
                        <ol className="flex items-stretch gap-3 overflow-x-auto pb-2">
                            {steps.map((item, index) => (
                                <li
                                    key={index}
                                    className="flex shrink-0 items-center gap-3"
                                >
                                    <div
                                        className={`grid w-64 gap-3 rounded-lg border p-3 ${selected === index ? 'border-primary bg-background ring-1 ring-primary' : 'bg-background'}`}
                                    >
                                        <button
                                            type="button"
                                            className="grid gap-2 text-left"
                                            aria-pressed={selected === index}
                                            onClick={() => setSelected(index)}
                                        >
                                            <span className="text-xs text-muted-foreground">
                                                Stage {index + 1}
                                            </span>
                                            <span className="font-medium">
                                                {item.name || 'Unnamed stage'}
                                            </span>
                                            <span className="text-xs text-muted-foreground">
                                                {item.approvers.length}{' '}
                                                approver(s) ·{' '}
                                                {item.completion_rule === 'all'
                                                    ? 'All must approve'
                                                    : 'Any one may approve'}
                                            </span>
                                            <span className="flex items-center gap-1 text-xs">
                                                <GitBranch className="size-3" />
                                                {previewStep(
                                                    item,
                                                    previewAmount,
                                                    requestType,
                                                    departmentId,
                                                )}
                                            </span>
                                        </button>
                                        <div className="flex gap-1">
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                type="button"
                                                aria-label={`Move stage ${index + 1} earlier`}
                                                disabled={index === 0}
                                                onClick={() => move(index, -1)}
                                            >
                                                <ArrowLeft className="size-3" />
                                            </Button>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                type="button"
                                                aria-label={`Move stage ${index + 1} later`}
                                                disabled={
                                                    index === steps.length - 1
                                                }
                                                onClick={() => move(index, 1)}
                                            >
                                                <ArrowRight className="size-3" />
                                            </Button>
                                        </div>
                                    </div>
                                    {index < steps.length - 1 && (
                                        <ArrowRight
                                            className="size-4 text-muted-foreground"
                                            aria-hidden
                                        />
                                    )}
                                </li>
                            ))}
                        </ol>
                        <Button
                            type="button"
                            variant="outline"
                            className="w-fit"
                            disabled={steps.length >= 30}
                            onClick={() => {
                                setSelected(steps.length);
                                setSteps((current) => [
                                    ...current,
                                    emptyStep(),
                                ]);
                            }}
                        >
                            <Plus className="size-4" />
                            Add stage
                        </Button>
                        <p className="text-xs text-muted-foreground">
                            Preview evaluates the example amount and selected
                            department/type. Other request fields are resolved
                            when a real request is submitted. Saving creates a
                            draft; publishing activates a version.
                        </p>
                    </section>
                    {step && (
                        <section
                            className="grid gap-5 rounded-xl border bg-card p-5"
                            aria-label={`Edit stage ${selected + 1}`}
                        >
                            <div className="flex justify-between gap-3">
                                <h2 className="font-semibold">
                                    Stage {selected + 1}:{' '}
                                    {step.name || 'New stage'}
                                </h2>
                                <Button
                                    type="button"
                                    variant="ghost"
                                    size="sm"
                                    disabled={steps.length === 1}
                                    onClick={() => {
                                        setSteps((current) =>
                                            current.filter(
                                                (_, index) =>
                                                    index !== selected,
                                            ),
                                        );
                                        setSelected(Math.max(0, selected - 1));
                                    }}
                                >
                                    <Trash2 className="size-4" />
                                    Remove stage
                                </Button>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-2">
                                <div className="grid gap-2">
                                    <Label htmlFor="step-name">
                                        Stage name
                                    </Label>
                                    <Input
                                        id="step-name"
                                        value={step.name}
                                        onChange={(event) =>
                                            patch(selected, {
                                                name: event.target.value,
                                            })
                                        }
                                        maxLength={255}
                                        required
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="completion">
                                        Completion rule
                                    </Label>
                                    <select
                                        id="completion"
                                        className={selectClass}
                                        value={step.completion_rule}
                                        onChange={(event) =>
                                            patch(selected, {
                                                completion_rule:
                                                    event.target.value,
                                            })
                                        }
                                    >
                                        {completionRules.map((rule) => (
                                            <option
                                                key={rule.value}
                                                value={rule.value}
                                            >
                                                {rule.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                            <div className="grid gap-3">
                                <h3 className="text-sm font-medium">
                                    Approvers
                                </h3>
                                <div className="grid gap-3 md:grid-cols-2">
                                    {step.approvers.map((approver, index) => (
                                        <div
                                            className="grid gap-3 rounded-md bg-muted/40 p-3"
                                            key={index}
                                        >
                                            <div className="grid gap-2">
                                                <Label
                                                    htmlFor={`approver-${index}`}
                                                >
                                                    Approver {index + 1}
                                                </Label>
                                                <select
                                                    id={`approver-${index}`}
                                                    className={selectClass}
                                                    value={
                                                        approver.approver_type
                                                    }
                                                    onChange={(event) =>
                                                        patch(selected, {
                                                            approvers:
                                                                step.approvers.map(
                                                                    (
                                                                        value,
                                                                        position,
                                                                    ) =>
                                                                        position ===
                                                                        index
                                                                            ? {
                                                                                  approver_type:
                                                                                      event
                                                                                          .target
                                                                                          .value,
                                                                                  user_id:
                                                                                      '',
                                                                                  role_name:
                                                                                      '',
                                                                              }
                                                                            : value,
                                                                ),
                                                        })
                                                    }
                                                >
                                                    {approverTypes.map(
                                                        (type) => (
                                                            <option
                                                                key={type.value}
                                                                value={
                                                                    type.value
                                                                }
                                                            >
                                                                {type.label}
                                                            </option>
                                                        ),
                                                    )}
                                                </select>
                                            </div>
                                            {approver.approver_type ===
                                                'role' && (
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`role-${index}`}
                                                    >
                                                        Role
                                                    </Label>
                                                    <select
                                                        id={`role-${index}`}
                                                        className={selectClass}
                                                        value={
                                                            approver.role_name
                                                        }
                                                        required
                                                        onChange={(event) =>
                                                            patch(selected, {
                                                                approvers:
                                                                    step.approvers.map(
                                                                        (
                                                                            value,
                                                                            position,
                                                                        ) =>
                                                                            position ===
                                                                            index
                                                                                ? {
                                                                                      ...value,
                                                                                      role_name:
                                                                                          event
                                                                                              .target
                                                                                              .value,
                                                                                  }
                                                                                : value,
                                                                    ),
                                                            })
                                                        }
                                                    >
                                                        <option
                                                            value=""
                                                            disabled
                                                        >
                                                            Select role
                                                        </option>
                                                        {roles.map((role) => (
                                                            <option
                                                                key={role.value}
                                                                value={
                                                                    role.value
                                                                }
                                                            >
                                                                {role.label}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </div>
                                            )}
                                            {approver.approver_type ===
                                                'user' && (
                                                <div className="grid gap-2">
                                                    <Label
                                                        htmlFor={`user-${index}`}
                                                    >
                                                        User
                                                    </Label>
                                                    <select
                                                        id={`user-${index}`}
                                                        className={selectClass}
                                                        value={approver.user_id}
                                                        required
                                                        onChange={(event) =>
                                                            patch(selected, {
                                                                approvers:
                                                                    step.approvers.map(
                                                                        (
                                                                            value,
                                                                            position,
                                                                        ) =>
                                                                            position ===
                                                                            index
                                                                                ? {
                                                                                      ...value,
                                                                                      user_id:
                                                                                          event
                                                                                              .target
                                                                                              .value,
                                                                                  }
                                                                                : value,
                                                                    ),
                                                            })
                                                        }
                                                    >
                                                        <option
                                                            value=""
                                                            disabled
                                                        >
                                                            Select user
                                                        </option>
                                                        {users.map((user) => (
                                                            <option
                                                                key={user.id}
                                                                value={user.id}
                                                            >
                                                                {user.name}
                                                            </option>
                                                        ))}
                                                    </select>
                                                </div>
                                            )}
                                            <Button
                                                type="button"
                                                variant="ghost"
                                                size="sm"
                                                className="w-fit"
                                                disabled={
                                                    step.approvers.length === 1
                                                }
                                                onClick={() =>
                                                    patch(selected, {
                                                        approvers:
                                                            step.approvers.filter(
                                                                (_, position) =>
                                                                    position !==
                                                                    index,
                                                            ),
                                                    })
                                                }
                                            >
                                                Remove approver
                                            </Button>
                                        </div>
                                    ))}
                                </div>
                                <Button
                                    type="button"
                                    variant="outline"
                                    className="w-fit"
                                    disabled={step.approvers.length >= 20}
                                    onClick={() =>
                                        patch(selected, {
                                            approvers: [
                                                ...step.approvers,
                                                emptyApprover(),
                                            ],
                                        })
                                    }
                                >
                                    Add parallel approver
                                </Button>
                            </div>
                            <div className="grid gap-3">
                                <h3 className="text-sm font-medium">
                                    Conditions — all must match
                                </h3>
                                {step.conditions.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        This stage runs for every request.
                                    </p>
                                )}
                                {step.conditions.map((condition, index) => (
                                    <div
                                        key={index}
                                        className="grid items-end gap-3 md:grid-cols-4"
                                    >
                                        <div className="grid gap-2">
                                            <Label htmlFor={`field-${index}`}>
                                                Request field
                                            </Label>
                                            <Input
                                                id={`field-${index}`}
                                                value={condition.field}
                                                placeholder="amount"
                                                required
                                                maxLength={50}
                                                onChange={(event) =>
                                                    patch(selected, {
                                                        conditions:
                                                            step.conditions.map(
                                                                (
                                                                    value,
                                                                    position,
                                                                ) =>
                                                                    position ===
                                                                    index
                                                                        ? {
                                                                              ...value,
                                                                              field: event
                                                                                  .target
                                                                                  .value,
                                                                          }
                                                                        : value,
                                                            ),
                                                    })
                                                }
                                            />
                                        </div>
                                        <div className="grid gap-2">
                                            <Label
                                                htmlFor={`operator-${index}`}
                                            >
                                                Comparison
                                            </Label>
                                            <select
                                                id={`operator-${index}`}
                                                className={selectClass}
                                                value={condition.operator}
                                                onChange={(event) =>
                                                    patch(selected, {
                                                        conditions:
                                                            step.conditions.map(
                                                                (
                                                                    value,
                                                                    position,
                                                                ) =>
                                                                    position ===
                                                                    index
                                                                        ? {
                                                                              ...value,
                                                                              operator:
                                                                                  event
                                                                                      .target
                                                                                      .value,
                                                                          }
                                                                        : value,
                                                            ),
                                                    })
                                                }
                                            >
                                                {operators.map((operator) => (
                                                    <option
                                                        key={operator.value}
                                                        value={operator.value}
                                                    >
                                                        {operator.label}
                                                    </option>
                                                ))}
                                            </select>
                                        </div>
                                        <div className="grid gap-2">
                                            <Label htmlFor={`value-${index}`}>
                                                Value
                                            </Label>
                                            {typeof condition.value ===
                                            'boolean' ? (
                                                <select
                                                    id={`value-${index}`}
                                                    className={selectClass}
                                                    value={String(
                                                        condition.value,
                                                    )}
                                                    onChange={(event) =>
                                                        patch(selected, {
                                                            conditions:
                                                                step.conditions.map(
                                                                    (
                                                                        item,
                                                                        position,
                                                                    ) =>
                                                                        position ===
                                                                        index
                                                                            ? {
                                                                                  ...item,
                                                                                  value:
                                                                                      event
                                                                                          .target
                                                                                          .value ===
                                                                                      'true',
                                                                              }
                                                                            : item,
                                                                ),
                                                        })
                                                    }
                                                >
                                                    <option value="true">
                                                        True
                                                    </option>
                                                    <option value="false">
                                                        False
                                                    </option>
                                                </select>
                                            ) : (
                                                <Input
                                                    id={`value-${index}`}
                                                    value={condition.value}
                                                    maxLength={255}
                                                    required
                                                    onChange={(event) =>
                                                        patch(selected, {
                                                            conditions:
                                                                step.conditions.map(
                                                                    (
                                                                        value,
                                                                        position,
                                                                    ) =>
                                                                        position ===
                                                                        index
                                                                            ? {
                                                                                  ...value,
                                                                                  value: event
                                                                                      .target
                                                                                      .value,
                                                                              }
                                                                            : value,
                                                                ),
                                                        })
                                                    }
                                                />
                                            )}
                                        </div>
                                        <Button
                                            type="button"
                                            variant="outline"
                                            onClick={() =>
                                                patch(selected, {
                                                    conditions:
                                                        step.conditions.filter(
                                                            (_, position) =>
                                                                position !==
                                                                index,
                                                        ),
                                                })
                                            }
                                        >
                                            Remove condition
                                        </Button>
                                    </div>
                                ))}
                                <Button
                                    type="button"
                                    className="w-fit"
                                    variant="outline"
                                    disabled={step.conditions.length >= 20}
                                    onClick={() =>
                                        patch(selected, {
                                            conditions: [
                                                ...step.conditions,
                                                {
                                                    field: 'amount',
                                                    operator: 'gte',
                                                    value: '',
                                                },
                                            ],
                                        })
                                    }
                                >
                                    Add condition
                                </Button>
                            </div>
                            <div className="grid gap-4 sm:grid-cols-3">
                                <div className="grid gap-2">
                                    <Label htmlFor="deadline">
                                        Deadline (hours)
                                    </Label>
                                    <Input
                                        id="deadline"
                                        type="number"
                                        min={1}
                                        max={720}
                                        value={step.deadline_hours}
                                        onChange={(event) =>
                                            patch(selected, {
                                                deadline_hours:
                                                    event.target.value,
                                            })
                                        }
                                    />
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="escalation">
                                        Escalate to role
                                    </Label>
                                    <select
                                        id="escalation"
                                        className={selectClass}
                                        value={step.escalate_to_role}
                                        onChange={(event) =>
                                            patch(selected, {
                                                escalate_to_role:
                                                    event.target.value,
                                            })
                                        }
                                    >
                                        <option value="">No escalation</option>
                                        {roles.map((role) => (
                                            <option
                                                key={role.value}
                                                value={role.value}
                                            >
                                                {role.label}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                                <div className="grid gap-2">
                                    <Label htmlFor="permission">
                                        Required permission
                                    </Label>
                                    <select
                                        id="permission"
                                        className={selectClass}
                                        value={step.required_permission}
                                        onChange={(event) =>
                                            patch(selected, {
                                                required_permission:
                                                    event.target.value,
                                            })
                                        }
                                    >
                                        {permissions.map((permission) => (
                                            <option
                                                key={permission}
                                                value={permission}
                                            >
                                                {permission}
                                            </option>
                                        ))}
                                    </select>
                                </div>
                            </div>
                            <label className="flex items-center gap-2 text-sm">
                                <Checkbox
                                    checked={step.prevent_self_approval}
                                    onCheckedChange={(checked) =>
                                        patch(selected, {
                                            prevent_self_approval:
                                                checked === true,
                                        })
                                    }
                                />
                                Prevent self-approval at this stage
                            </label>
                        </section>
                    )}
                    <div aria-live="polite" className="grid gap-1">
                        {Object.entries(errors).map(([field, message]) => (
                            <InputError key={field} message={message} />
                        ))}
                    </div>
                    <Button
                        type="submit"
                        className="w-fit"
                        disabled={processing}
                    >
                        <ArrowDown className="size-4" />
                        {submitLabel}
                    </Button>
                </>
            )}
        </Form>
    );
}
