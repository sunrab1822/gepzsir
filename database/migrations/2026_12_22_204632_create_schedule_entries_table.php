<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('frequency_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('performance_task_id')->nullable()->constrained()->nullOnDelete();
            $table->date('date');
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete()->comment('Karbantartó');
            $table->unsignedSmallInteger('planned_minutes')->default(0);
            $table->enum('status', ['planned', 'completed'])->default('planned');
            $table->enum('source', ['manual', 'auto'])->default('manual');
            $table->foreignId('schedule_draft_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('work_order_id')->nullable()->comment('Lezáró munkalap');
            $table->timestamps();

            $table->index(['date', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_entries');
    }
};
