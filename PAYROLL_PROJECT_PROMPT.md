# Modern Payroll & Workforce Management System

## Technology Stack

- **Backend:** Laravel
- **Frontend:** React + TypeScript
- **Framework:** Laravel React Starter Kit with Inertia.js
- **Styling:** Tailwind CSS + shadcn/ui
- **Authorization:** Spatie Laravel Permission
- **Architecture:** Feature-Based Modular Monolith
- **Database:** Existing configured database
- **Testing:** Pest or PHPUnit

## Project Objective

Build a modern, scalable Payroll and Workforce Management System for **ONE COMPANY with MULTIPLE DEPARTMENTS**.

This is an internal company payroll application, **not a multi-tenant SaaS platform**.

Do not implement multi-company management, multi-tenancy, organization switching, company registration, subscription billing, tenant-specific databases, or company/organization IDs for tenant isolation.

**Highest priority: Role-Based Access Control (RBAC), department hierarchy, and hierarchical approval workflows.** Do not implement payroll calculations until these foundations are completed and tested.

---

## Phase 1 — Feature-Based Architecture

Use a modular monolith and preserve existing Laravel Starter Kit conventions.

### Backend

```text
app/
├── Features/
│   ├── AccessControl/
│   ├── Departments/
│   ├── Employees/
│   ├── Approvals/
│   ├── Attendance/
│   ├── Leave/
│   ├── Compensation/
│   ├── Payroll/
│   ├── Compliance/
│   ├── Benefits/
│   ├── Analytics/
│   ├── Reports/
│   ├── Notifications/
│   └── AuditLogs/
├── Shared/
│   ├── Contracts/
│   ├── Enums/
│   ├── Exceptions/
│   ├── Middleware/
│   └── Support/
├── Models/
│   └── User.php
└── Providers/
```

### Frontend

```text
resources/js/
├── features/
│   ├── access-control/
│   ├── departments/
│   ├── employees/
│   ├── approvals/
│   ├── attendance/
│   ├── leave/
│   ├── compensation/
│   ├── payroll/
│   ├── analytics/
│   └── reports/
├── components/ui/
├── hooks/
├── layouts/
├── lib/
├── pages/
├── types/
└── app.tsx
```

Backend features may contain `Actions/`, `Controllers/`, `Models/`, `Requests/`, `Services/`, `Policies/`, `DTOs/`, `Enums/`, `Events/`, `Listeners/`, and `routes.php`. Only create directories when needed. Maintain compatibility with the existing Inertia page resolver.

---

## Phase 2 — Department Hierarchy

```text
Company (conceptual root)
├── Human Resources
│   ├── Recruitment
│   ├── Employee Relations
│   └── HR Operations
├── Finance
│   ├── Accounting
│   ├── Payroll
│   └── Budget Management
├── Information Technology
│   ├── Software Development
│   │   ├── Frontend Team
│   │   └── Backend Team
│   ├── IT Support
│   └── Infrastructure
├── Sales
│   ├── Sales Operations
│   └── Customer Accounts
└── Operations
    ├── Logistics
    └── Administration
```

The company is a conceptual root, **not** a separate company-management module.

### Department requirements

1. Create, update, archive, and restore departments.
2. Support nested departments, with cycle prevention and configurable depth limits.
3. Assign department managers and supervisors, including multiple managers when authorized.
4. Assign employees to primary and secondary departments.
5. Support cross-department assignments and effective-dated transfer history.
6. Support department-specific payroll approvals.
7. Track department budgets and labor cost allocations.
8. Provide an interactive department hierarchy viewer.
9. Support active and inactive departments.
10. Prevent destructive deletion of departments linked to historical payroll.
11. Do not automatically grant access to descendant departments unless explicitly configured.

---

## Phase 3 — Spatie Role-Based Access Control (Highest Priority)

Install and configure a compatible version of `spatie/laravel-permission`. Use Spatie for roles and permissions, and a separate domain authorization layer for department/resource scopes.

### Default roles

```text
System Administrator
├── HR Director
│   └── HR Manager
│       └── HR Officer
├── Finance Director
│   └── Payroll Manager
│       └── Payroll Officer
├── Department Manager
│   └── Team Leader
│       └── Employee
└── Auditor
```

These are illustrative functional/reporting relationships, **not automatic permission inheritance**. The Auditor is read-only by default. System Administrators remain subject to sensitive-data controls and separation-of-duties rules.

### Granular permissions

```text
dashboard.view
roles.view
roles.create
roles.update
roles.delete
roles.assign
permissions.view
permissions.assign
departments.view
departments.create
departments.update
departments.archive
departments.manage-members
departments.manage-managers
employees.view
employees.create
employees.update
employees.archive
employees.transfer
attendance.view
attendance.create
attendance.update
attendance.approve
leave.view
leave.create
leave.approve
leave.reject
payroll.view
payroll.create
payroll.calculate
payroll.submit
payroll.review
payroll.approve
payroll.finalize
payroll.export
payroll.release
compensation.view
compensation.create
compensation.update
compensation.approve
approvals.view
approvals.create
approvals.review
approvals.approve
approvals.reject
approvals.delegate
approvals.manage-workflows
reports.view
reports.export
audit-logs.view
```

Seed default roles and permissions. Prefer permission-based checks over hardcoded role names.

### Department-scoped authorization

Support these scopes:

- All departments
- Assigned departments
- Assigned departments and explicitly authorized descendants
- Specific departments
- Own team
- Own employee records

Examples:

- An IT Department Manager can manage authorized IT employees but cannot access Finance salary records.
- A Payroll Officer can process authorized departments' payroll without permission to modify employee salaries.
- A Team Leader can approve authorized attendance without accessing confidential payroll data.

Effective access combines **Spatie permission + resource scope + ownership/assignment + business restrictions**. Use Laravel Policies, Gates, and server-side query scoping. Hidden React controls are not a security boundary.

### Role management interface

```text
/settings/access-control
/settings/access-control/roles
/settings/access-control/permissions
/settings/access-control/assignments
/settings/access-control/scopes
```

Implement role CRUD, permission matrix, user role assignments, department scopes, effective permission preview, change history, protected system roles, and privilege-escalation prevention. No administrator may grant access beyond their delegated authority.

---

## Phase 4 — Hierarchical Approval Engine

Build a reusable approval engine independent of Payroll.

### Illustrative hierarchy

```text
Employee / Request Creator
         ↓
Team Leader
         ↓
Department Manager
         ↓
HR Manager
         ↓
Finance / Payroll Manager
         ↓
Final Authorized Approver
```

Not every request requires every stage. Approval chains must be configurable by request type, department, and conditions.

### Supported request types

- Attendance corrections
- Overtime requests
- Leave requests
- Salary adjustments
- Employee transfers
- Payroll runs and adjustments
- Department budget requests
- Employee reimbursements

### Workflow capabilities

1. Sequential and parallel approvals
2. Conditional steps and amount-based thresholds
3. Department-specific workflows
4. Dynamic approver resolution
5. Delegation with start/end dates
6. Escalation rules and deadlines
7. Rejection, resubmission, and comments
8. Supporting attachments and notifications
9. Complete decision history
10. Published workflow versions and immutable request snapshots

### Example payroll approval chain

```text
Payroll Officer
      ↓
Department Manager
      ↓
HR Manager
      ↓
Payroll Manager
      ↓
Finance Director
      ↓
Authorized Payroll Releaser
```

Enforce separation of duties: a payroll preparer must not independently approve and release that same run. Prevent self-approval for protected workflows. Each approval must verify the current user's permission, resource scope, assignment to the active step, request status, and valid delegation where applicable. Role seniority alone never authorizes approval.

Use transactions, concurrency-safe transitions, idempotency, and duplicate-approval prevention. Do not silently change in-progress workflows when a new version is published.

### Approval pages

```text
/approvals
/approvals/pending
/approvals/history
/approvals/workflows
/approvals/workflows/create
```

Provide a workflow builder with stage ordering, approver role/user assignment, conditions, escalation settings, preview, version publishing, and disable controls.

---

## Phase 5 — Database Architecture

### Department management

```text
departments
department_managers
department_assignments
department_budgets
department_transfers
```

### Access control

Use Spatie's standard tables:

```text
roles
permissions
model_has_roles
model_has_permissions
role_has_permissions
```

Additional custom tables as needed:

```text
access_scope_assignments
role_hierarchy_rules
```

### Approval engine

```text
approval_workflows
approval_workflow_versions
approval_steps
approval_step_approvers
approval_requests
approval_request_steps
approval_decisions
approval_delegations
```

### Employees and auditing

```text
employees
employee_assignments
employment_contracts
salary_histories
audit_logs
```

Do not create company or tenant tables. Use appropriate foreign keys, unique constraints, indexes, effective dates, and archival strategies. Preserve historical payroll and approval data. Do not unnecessarily alter Spatie-managed tables.

---

## Phase 6 — Modern React Interface

Use the existing Starter Kit conventions, Tailwind, and shadcn/ui where available.

**Access Control:** roles dashboard, permission matrix, assignments, scope configuration.

**Department Management:** hierarchy viewer, directory, details, managers, employee membership, budgets.

**Approval Management:** pending approvals, my requests, department approvals, timeline, workflow builder, delegation.

Use reusable components, TypeScript types, validation, responsive layouts, accessible controls, and clear loading/empty/error states. Recheck all permissions on the backend.

---

## Phase 7 — Security and Audit Logs

Audit role changes, permission assignments, department manager changes, employee transfers, approval decisions, delegations, payroll authorization, and workflow modifications.

Use append-only audit records with actor, action, resource, timestamp, and necessary before/after metadata. Restrict access to audit records and avoid unnecessary sensitive payroll values. Implement tamper detection where feasible. Use transactions and concurrency controls for sensitive state transitions.

---

## Phase 8 — Automated Testing

Test at minimum:

1. Role creation and permission assignment
2. Unauthorized permission escalation
3. Department isolation and nested department scopes
4. Cross-department employee assignments and transfers
5. Manager reassignment
6. Sequential, parallel, and conditional approvals
7. Unauthorized and self-approval attempts
8. Expired delegations
9. Concurrent approval attempts and duplicate prevention
10. Workflow version preservation
11. Rejection and resubmission
12. Audit log creation
13. Separation of payroll preparation, approval, and release

Include negative authorization tests, not just successful scenarios.

---

## Implementation Milestones

### Milestone 1 — RBAC Foundation

- Inspect the existing codebase, Laravel version, auth implementation, dependencies, routes, and migrations.
- Install Spatie Laravel Permission.
- Create default roles and permissions.
- Implement role/permission administration.
- Add policies, access scopes, and authorization tests.

### Milestone 2 — Department Hierarchy

- Build department models and migrations.
- Implement nested departments, manager assignments, and employee membership.
- Enforce department-level permissions.
- Build department management UI.

### Milestone 3 — Hierarchical Approval Engine

- Implement approval workflow models and versioning.
- Add sequential, parallel, and conditional approvals.
- Implement approver resolution, delegation, and separation of duties.
- Build approval UI and security tests.

### Milestone 4 — Employee Management

- Employee profiles, department assignments, transfers, and employment history.

### Milestone 5 — Payroll Foundation

- Attendance, compensation, payroll calculations, deductions, payslips, and approval integration.
- Use deterministic, versioned payroll calculations rather than AI-generated calculations.

### Milestone 6 — Advanced Features

- Payroll Time Machine
- Workforce Digital Twin
- Payroll anomaly detection
- Visual workflow automation
- Department payroll analytics

---

## Instructions for the Coding Agent

**Before writing code**, inspect the project and present:

1. Current architecture assessment
2. Proposed feature-based folder structure
3. Department hierarchy design
4. Spatie RBAC and resource-scope model
5. Approval engine architecture
6. Database ERD and migration plan
7. Default roles/permissions matrix
8. Approval state diagram
9. Security and testing plan

Do not generate the whole application at once. After architecture review, implement **Milestone 1 only**, then validate it before proceeding.

Keep controllers thin and business logic in feature-specific Actions and Services. Avoid duplicated logic, unnecessary packages, premature microservices, and hardcoded role checks.

**Keep three hierarchies distinct:**

1. **Department hierarchy:** who reports to whom.
2. **Authorization hierarchy:** who may access which resources.
3. **Approval hierarchy:** who may approve which requests and at what stage.

**Final target: ONE COMPANY, MULTIPLE DEPARTMENTS, FLEXIBLE SPATIE RBAC, AND CONFIGURABLE HIERARCHICAL APPROVALS.**
