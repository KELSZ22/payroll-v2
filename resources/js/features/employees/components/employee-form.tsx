import { Form } from '@inertiajs/react';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import type { EmployeeDepartment, EmployeeProfile } from '@/types/employees';

type Props = {
    action: { action: string; method: 'post' | 'put' };
    employee?: EmployeeProfile;
    departments?: EmployeeDepartment[];
};

const fields = [
    ['employee_number', 'Employee number', 'text'],
    ['first_name', 'First name', 'text'],
    ['last_name', 'Last name', 'text'],
    ['email', 'Work email', 'email'],
    ['phone', 'Phone', 'tel'],
    ['job_title', 'Job title', 'text'],
    ['hired_on', 'Hire date', 'date'],
    ['ended_on', 'Employment end date', 'date'],
] as const;

export const selectClass =
    'h-9 w-full rounded-md border border-input bg-background px-3 text-sm shadow-xs focus-visible:ring-2 focus-visible:ring-ring';

export function EmployeeForm({ action, employee, departments = [] }: Props) {
    return (
        <Form {...action} className="form-sheet grid max-w-3xl gap-6">
            {({ errors, processing }) => (
                <>
                    <div className="grid gap-5 sm:grid-cols-2">
                        {fields.map(([name, label, type]) => (
                            <div key={name} className="grid gap-2">
                                <Label htmlFor={name}>{label}</Label>
                                <Input
                                    id={name}
                                    name={name}
                                    type={type}
                                    defaultValue={employee?.[name] ?? ''}
                                    required={[
                                        'employee_number',
                                        'first_name',
                                        'last_name',
                                        'email',
                                        'hired_on',
                                    ].includes(name)}
                                />
                                <InputError message={errors[name]} />
                            </div>
                        ))}
                        <div className="grid gap-2">
                            <Label htmlFor="employment_type">
                                Employment type
                            </Label>
                            <select
                                id="employment_type"
                                name="employment_type"
                                className={selectClass}
                                defaultValue={employee?.employment_type ?? ''}
                            >
                                <option value="">Select type</option>
                                <option value="regular">Regular</option>
                                <option value="probationary">
                                    Probationary
                                </option>
                                <option value="contract">Contract</option>
                                <option value="part_time">Part time</option>
                                <option value="intern">Intern</option>
                            </select>
                            <InputError message={errors.employment_type} />
                        </div>
                        <div className="grid gap-2">
                            <Label htmlFor="status">Status</Label>
                            <select
                                id="status"
                                name="status"
                                className={selectClass}
                                defaultValue={employee?.status ?? 'active'}
                            >
                                <option value="active">Active</option>
                                <option value="inactive">Inactive</option>
                            </select>
                            <InputError message={errors.status} />
                        </div>
                        {!employee && (
                            <div className="grid gap-2 sm:col-span-2">
                                <Label htmlFor="department_id">
                                    Primary department
                                </Label>
                                <select
                                    id="department_id"
                                    name="department_id"
                                    className={selectClass}
                                    defaultValue=""
                                    required
                                >
                                    <option value="" disabled>
                                        Select department
                                    </option>
                                    {departments.map((department) => (
                                        <option
                                            key={department.id}
                                            value={department.id}
                                        >
                                            {department.name}
                                        </option>
                                    ))}
                                </select>
                                {departments.length === 0 && (
                                    <p className="text-sm text-muted-foreground">
                                        An active department within your scope
                                        is required.
                                    </p>
                                )}
                                <InputError message={errors.department_id} />
                            </div>
                        )}
                    </div>
                    <div className="grid gap-2">
                        <Label htmlFor="reason">
                            Reason for {employee ? 'change' : 'creation'}
                        </Label>
                        <Input
                            id="reason"
                            name="reason"
                            maxLength={255}
                            required
                        />
                        <InputError message={errors.reason} />
                        <p className="text-sm text-muted-foreground">
                            Profile changes are retained in the employment
                            timeline. Set an employee to inactive before
                            recording an employment end date.
                        </p>
                    </div>
                    <Button
                        className="w-fit"
                        disabled={
                            processing ||
                            (!employee && departments.length === 0)
                        }
                    >
                        {employee ? 'Save employee' : 'Create employee'}
                    </Button>
                </>
            )}
        </Form>
    );
}
