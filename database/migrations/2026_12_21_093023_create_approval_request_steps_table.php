<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('approval_request_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_request_id')->constrained()->cascadeOnDelete();
            $table->foreignId('approval_step_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->unsignedInteger('position');
            $table->string('completion_rule');
            $table->json('conditions')->nullable();
            $table->unsignedInteger('deadline_hours')->nullable();
            $table->string('escalate_to_role')->nullable();
            $table->string('required_permission')->nullable();
            $table->boolean('prevent_self_approval')->default(true);
            $table->json('resolved_approvers');
            $table->string('status');
            $table->timestamp('due_at')->nullable();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('escalated_at')->nullable();
            $table->timestamps();

            $table->unique(['approval_request_id', 'position']);
            $table->index(['status', 'due_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_request_steps');
    }
};
