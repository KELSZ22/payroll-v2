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
        Schema::create('approval_step_approvers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_step_id')->constrained()->cascadeOnDelete();
            $table->string('approver_type');
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('role_name')->nullable();
            $table->timestamps();

            $table->index(['approval_step_id', 'approver_type']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_step_approvers');
    }
};
