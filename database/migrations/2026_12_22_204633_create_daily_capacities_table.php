<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_capacities', function (Blueprint $table) {
            $table->id();
            $table->date('date')->unique();
            $table->unsignedSmallInteger('minutes')->default(0)->comment('Rendelkezésre álló karbantartói percek');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_capacities');
    }
};
