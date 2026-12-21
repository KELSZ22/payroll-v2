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
        Schema::create('approval_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('approval_workflow_version_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('position');
            $table->string('completion_rule');
            $table->json('conditions')->nullable();
            $table->unsignedInteger('deadline_hours')->nullable();
            $table->string('escalate_to_role')->nullable();
            $table->string('required_permission')->nullable();
            $table->boolean('prevent_self_approval')->default(true);
            $table->timestamps();

            $table->unique(['approval_workflow_version_id', 'position']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_steps');
    }
};
