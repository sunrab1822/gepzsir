<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('schedule_drafts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('machine_id')->constrained()->cascadeOnDelete();
            $table->foreignId('frequency_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('year');
            $table->unsignedTinyInteger('week')->comment('ISO hét száma');
            $table->date('assigned_date')->nullable()->comment('Konkrét napra bontva');
            $table->unsignedSmallInteger('planned_minutes')->default(0);
            $table->enum('status', ['draft', 'dated', 'transferred'])->default('draft');
            $table->timestamps();

            $table->index(['year', 'week']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('schedule_drafts');
    }
};
