export type EmployeeProfile = {
    id: number;
    employee_number: string;
    first_name: string;
    last_name: string;
    full_name: string;
    email: string;
    phone: string | null;
    job_title: string | null;
    employment_type: string | null;
    status: string;
    hired_on: string | null;
    ended_on: string | null;
};

export type EmployeeDepartment = { id: number; name: string };

export type EmployeeAssignment = {
    id: number;
    department: EmployeeDepartment;
    assignment_type: string;
    starts_on: string;
    ends_on: string | null;
};
