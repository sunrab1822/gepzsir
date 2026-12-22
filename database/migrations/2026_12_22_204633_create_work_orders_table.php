<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('work_orders', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['pm', 'unplanned'])->comment('pm=tervezett, unplanned=eseti');
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('schedule_entry_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('frequency_id')->nullable()->constrained()->nullOnDelete()->comment('Tervezett: gyakoriság');
            $table->foreignId('performance_task_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('started_at')->nullable();
            $table->dateTime('finished_at')->nullable();
            $table->date('work_date')->comment('Elvégzés dátuma');
            $table->foreignId('employee_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete()->comment('Külsős karbantartó');
            $table->unsignedSmallInteger('repair_minutes')->default(0)->comment('Javítási idő percben');
            $table->unsignedSmallInteger('downtime_minutes')->default(0)->comment('Állásidő percben');
            $table->string('maintenance_kind', 10)->default('PM')->comment('PM vagy Javítás (hibajelleg)');
            $table->foreignId('error_type_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('action_type_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('hours_counter', 14, 1)->nullable()->comment('Üzemóra-állás az elvégzéskor');
            $table->decimal('pieces_counter', 14, 1)->nullable()->comment('Darabszámláló az elvégzéskor');
            $table->string('title')->nullable()->comment('Rövid megnevezés');
            $table->text('description')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete()->comment('Rögzítő');
            $table->timestamps();

            $table->index(['work_date', 'type']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('work_orders');
    }
};
