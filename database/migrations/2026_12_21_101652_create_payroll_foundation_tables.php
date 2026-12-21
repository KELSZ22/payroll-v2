<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('attendance_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->date('work_date');
            $table->unsignedSmallInteger('regular_minutes');
            $table->unsignedSmallInteger('overtime_minutes')->default(0);
            $table->string('status')->default('pending');
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->string('notes')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'work_date']);
            $table->index(['department_id', 'work_date', 'status']);
        });
        Schema::create('compensation_rates', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->date('effective_on');
            $table->string('currency', 3);
            $table->unsignedBigInteger('hourly_rate_minor');
            $table->unsignedInteger('overtime_multiplier_bps');
            $table->string('status')->default('pending');
            $table->string('reason');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->timestamps();
            $table->unique(['employee_id', 'effective_on']);
        });
        Schema::create('payroll_runs', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->foreignId('department_id')->constrained()->restrictOnDelete();
            $table->date('period_start');
            $table->date('period_end');
            $table->string('currency', 3);
            $table->string('status')->default('draft');
            $table->string('calculation_version')->nullable();
            $table->foreignId('prepared_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('approval_request_id')->nullable()->unique()->constrained()->restrictOnDelete();
            $table->unsignedBigInteger('gross_minor')->default(0);
            $table->unsignedBigInteger('deductions_minor')->default(0);
            $table->unsignedBigInteger('net_minor')->default(0);
            $table->foreignId('calculated_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('calculated_at')->nullable();
            $table->timestamp('finalized_at')->nullable();
            $table->timestamp('released_at')->nullable();
            $table->foreignId('finalized_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->foreignId('released_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->index(['department_id', 'period_start', 'period_end']);
        });
        Schema::create('payroll_adjustments', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->string('kind');
            $table->string('code');
            $table->string('description');
            $table->unsignedBigInteger('amount_minor');
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id', 'code']);
        });
        Schema::create('payroll_entries', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->restrictOnDelete();
            $table->foreignId('employee_id')->constrained()->restrictOnDelete();
            $table->json('snapshot');
            $table->unsignedBigInteger('gross_minor');
            $table->unsignedBigInteger('deductions_minor');
            $table->unsignedBigInteger('net_minor');
            $table->timestamps();
            $table->unique(['payroll_run_id', 'employee_id']);
        });
        Schema::create('payroll_entry_attendance', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_entry_id')->constrained('payroll_entries')->restrictOnDelete();
            $table->foreignId('attendance_entry_id')->unique()->constrained()->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_entry_attendance');
        Schema::dropIfExists('payroll_entries');
        Schema::dropIfExists('payroll_adjustments');
        Schema::dropIfExists('payroll_runs');
        Schema::dropIfExists('compensation_rates');
        Schema::dropIfExists('attendance_entries');
    }
};
