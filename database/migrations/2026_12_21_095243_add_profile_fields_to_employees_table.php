<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->string('phone', 50)->nullable();
            $table->string('job_title')->nullable();
            $table->string('employment_type')->nullable();
            $table->date('ended_on')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table): void {
            $table->dropColumn(['phone', 'job_title', 'employment_type', 'ended_on']);
        });
    }
};
