<?php

namespace App\Features\Payroll\Policies;

use App\Features\Payroll\Models\PayrollRun;
use App\Models\User;
use App\Shared\Support\WorkforceScope;

class PayrollRunPolicy
{
    public function __construct(private WorkforceScope $scope) {}

    public function viewAny(User $user): bool
    {
        return $user->can('payroll.view');
    }

    public function view(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.view') && $this->scope->department($user, $run->department_id);
    }

    public function create(User $user): bool
    {
        return $user->can('payroll.create');
    }

    public function calculate(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.calculate') && $this->scope->department($user, $run->department_id);
    }

    public function submit(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.submit') && $this->scope->department($user, $run->department_id);
    }

    public function finalize(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.finalize') && $this->scope->department($user, $run->department_id);
    }

    public function release(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.release') && $this->scope->department($user, $run->department_id);
    }

    public function cancel(User $user, PayrollRun $run): bool
    {
        return $user->can('payroll.create') && $this->scope->department($user, $run->department_id);
    }
}
