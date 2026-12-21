import { Head, Link } from '@inertiajs/react';
import Heading from '@/components/heading';
import { Badge } from '@/components/ui/badge';
import { Button } from '@/components/ui/button';
import { Card, CardContent, CardHeader, CardTitle } from '@/components/ui/card';
import { DepartmentTree } from '@/features/departments/components/department-tree';
import { create, index, show } from '@/routes/departments';
import type { DepartmentListItem, DepartmentTreeNode } from '@/types';

type Props = {
    tree: DepartmentTreeNode[];
    departments: DepartmentListItem[];
    can: {
        create: boolean;
    };
};

export default function DepartmentsIndex({ tree, departments, can }: Props) {
    return (
        <>
            <Head title="Departments" />
            <div className="flex flex-1 flex-col gap-6 p-4">
                <div className="flex items-start justify-between gap-4">
                    <Heading
                        title="Departments"
                        description="Review the company hierarchy, membership, and department status."
                    />
                    {can.create && (
                        <Button asChild>
                            <Link href={create()}>Create department</Link>
                        </Button>
                    )}
                </div>

                <div className="grid gap-4 xl:grid-cols-[minmax(0,1.1fr)_minmax(0,0.9fr)]">
                    <Card>
                        <CardHeader>
                            <CardTitle>Hierarchy</CardTitle>
                        </CardHeader>
                        <CardContent>
                            <DepartmentTree tree={tree} />
                        </CardContent>
                    </Card>

                    <Card>
                        <CardHeader>
                            <CardTitle>Directory</CardTitle>
                        </CardHeader>
                        <CardContent className="space-y-3">
                            {departments.length === 0 ? (
                                <p className="text-sm text-muted-foreground">
                                    No departments are available.
                                </p>
                            ) : (
                                departments.map((department) => (
                                    <div
                                        key={department.id}
                                        className="flex items-center justify-between gap-3 border-b pb-3 last:border-0"
                                    >
                                        <div>
                                            <p className="font-medium">
                                                {department.name}
                                            </p>
                                            <p className="text-sm text-muted-foreground">
                                                {department.code}
                                                {department.parent
                                                    ? ` · ${department.parent.name}`
                                                    : ' · Root'}
                                            </p>
                                        </div>
                                        <div className="flex items-center gap-2">
                                            <Badge
                                                variant="outline"
                                                className="capitalize"
                                            >
                                                {department.status}
                                            </Badge>
                                            <Button
                                                variant="outline"
                                                size="sm"
                                                asChild
                                            >
                                                <Link
                                                    href={show(department.id)}
                                                >
                                                    Open
                                                </Link>
                                            </Button>
                                        </div>
                                    </div>
                                ))
                            )}
                        </CardContent>
                    </Card>
                </div>
            </div>
        </>
    );
}

DepartmentsIndex.layout = {
    breadcrumbs: [
        {
            title: 'Departments',
            href: index(),
        },
    ],
};
