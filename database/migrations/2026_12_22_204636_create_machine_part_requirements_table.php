<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machine_part_requirements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('part_id')->constrained()->cascadeOnDelete();
            $table->decimal('quantity', 10, 2)->default(1);
            $table->enum('requirement_type', ['time', 'performance'])->comment('Időciklikus vagy teljesítményciklikus');
            $table->foreignId('frequency_id')->nullable()->constrained()->nullOnDelete()->comment('Időciklikus: gyakoriság');
            $table->foreignId('performance_cycle_id')->nullable()->constrained()->nullOnDelete()->comment('Teljesítményciklikus: ciklus');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machine_part_requirements');
    }
};
