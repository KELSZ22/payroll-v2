<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workforce_scenarios', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->string('version');
            $table->json('inputs');
            $table->json('result');
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('payroll_anomaly_scans', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_run_id')->constrained()->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->string('version');
            $table->json('findings');
            $table->json('rules');
            $table->timestamp('created_at')->useCurrent();
        });
        Schema::create('payroll_anomaly_reviews', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('payroll_anomaly_scan_id')->constrained()->restrictOnDelete();
            $table->foreignId('reviewed_by')->constrained('users')->restrictOnDelete();
            $table->string('finding_key');
            $table->string('decision');
            $table->string('note', 1000);
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['payroll_anomaly_scan_id', 'finding_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payroll_anomaly_reviews');
        Schema::dropIfExists('payroll_anomaly_scans');
        Schema::dropIfExists('workforce_scenarios');
    }
};
