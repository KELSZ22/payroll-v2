<?php

namespace App\Console\Commands;

use App\Features\Approvals\Services\ApprovalEngine;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('approvals:escalate-overdue')]
#[Description('Escalate approval steps that have passed their deadline')]
class EscalateOverdueApprovalsCommand extends Command
{
    /**
     * Execute the console command.
     */
    public function handle(ApprovalEngine $engine): int
    {
        $count = $engine->escalateOverdue();

        $this->info("Escalated {$count} overdue approval step(s).");

        return self::SUCCESS;
    }
}
