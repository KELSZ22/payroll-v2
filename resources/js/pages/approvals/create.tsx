import { Form, Head } from '@inertiajs/react';
import { useState } from 'react';
import Heading from '@/components/heading';
import InputError from '@/components/input-error';
import { Button } from '@/components/ui/button';
import { Input } from '@/components/ui/input';
import { Label } from '@/components/ui/label';
import {
    Select,
    SelectContent,
    SelectItem,
    SelectTrigger,
    SelectValue,
} from '@/components/ui/select';
import { ApprovalsNav } from '@/features/approvals/components/approvals-nav';
import { create, index, store } from '@/routes/approvals';
import type { ApprovalOption } from '@/types';

type Props = {
    requestTypes: ApprovalOption[];
    departments: Array<{ id: number; name: string; code: string }>;
};

export default function CreateApprovalRequest({
    requestTypes,
    departments,
}: Props) {
    const [requestType, setRequestType] = useState(
        requestTypes[0]?.value ?? 'leave',
    );
    const [departmentId, setDepartmentId] = useState(
        departments[0]?.id.toString() ?? 'none',
    );

    return (
        <>
            <Head title="New approval request" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <Heading
                    title="New approval request"
                    description="Submit a request using the published workflow for its type and department."
                />
                <ApprovalsNav />
                <Form
                    {...store.form()}
                    encType="multipart/form-data"
                    className="max-w-xl space-y-6"
                >
                    {({ errors, processing }) => (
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
                                <InputError message={errors.request_type} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="title">Title</Label>
                                <Input id="title" name="title" required />
                                <InputError message={errors.title} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="summary">Summary</Label>
                                <textarea
                                    id="summary"
                                    name="summary"
                                    className="min-h-24 w-full rounded-md border border-input bg-transparent px-3 py-2 text-sm shadow-xs outline-none focus-visible:border-ring focus-visible:ring-[3px] focus-visible:ring-ring/50"
                                />
                                <InputError message={errors.summary} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="amount">Amount</Label>
                                <Input
                                    id="amount"
                                    name="amount"
                                    type="number"
                                    min={0}
                                    step="0.01"
                                />
                                <InputError message={errors.amount} />
                            </div>
                            <div className="grid gap-2">
                                <Label>Department</Label>
                                <Select
                                    value={departmentId}
                                    onValueChange={setDepartmentId}
                                >
                                    <SelectTrigger>
                                        <SelectValue placeholder="No department" />
                                    </SelectTrigger>
                                    <SelectContent>
                                        <SelectItem value="none">
                                            No department
                                        </SelectItem>
                                        {departments.map((department) => (
                                            <SelectItem
                                                key={department.id}
                                                value={department.id.toString()}
                                            >
                                                {department.name} (
                                                {department.code})
                                            </SelectItem>
                                        ))}
                                    </SelectContent>
                                </Select>
                                <InputError message={errors.department_id} />
                            </div>
                            <div className="grid gap-2">
                                <Label htmlFor="attachments">
                                    Supporting attachments
                                </Label>
                                <Input
                                    id="attachments"
                                    name="attachments[]"
                                    type="file"
                                    multiple
                                />
                                <InputError message={errors.attachments} />
                            </div>
                            <Button type="submit" disabled={processing}>
                                Submit request
                            </Button>
                        </>
                    )}
                </Form>
            </div>
        </>
    );
}

CreateApprovalRequest.layout = {
    breadcrumbs: [
        {
            title: 'Approvals',
            href: index(),
        },
        {
            title: 'New request',
            href: create(),
        },
    ],
};
