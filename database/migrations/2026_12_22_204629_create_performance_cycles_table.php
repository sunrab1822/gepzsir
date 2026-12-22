<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_cycles', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('value')->comment('Ciklus értéke, pl. 1000');
            $table->enum('unit', ['ora', 'db'])->comment('Ciklusegység: üzemóra vagy darab');
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['value', 'unit']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_cycles');
    }
};
