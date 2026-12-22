<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_tasks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('performance_cycle_id')->constrained()->cascadeOnDelete();
            $table->string('description');
            $table->unsignedSmallInteger('norm_minutes')->default(0);
            $table->foreignId('specialization_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('alternative_frequency_id')->nullable()->constrained('frequencies')->nullOnDelete()->comment('Alternatív időciklus');
            $table->date('last_done_at')->nullable()->comment('Utolsó elvégzés dátuma');
            $table->decimal('last_done_counter', 14, 1)->nullable()->comment('Számlálóállás az utolsó elvégzéskor');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_tasks');
    }
};
