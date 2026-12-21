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
        Schema::create('approval_workflows', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('code')->unique();
            $table->string('request_type');
            $table->foreignId('department_id')->nullable()->constrained()->restrictOnDelete();
            $table->text('description')->nullable();
            $table->boolean('prevent_self_approval')->default(true);
            $table->boolean('require_separation_of_duties')->default(false);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['request_type', 'department_id', 'is_active']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('approval_workflows');
    }
};
