<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('frequencies', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique()->comment('W, BW, M, BM, QY, HY, Y, E');
            $table->string('name')->comment('Heti, Kétheti...');
            $table->unsignedSmallInteger('days')->nullable()->comment('Periódus napokban');
            $table->unsignedTinyInteger('level')->default(0)->comment('Hierarchia: minél nagyobb, annál ritkább');
            $table->unsignedTinyInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('frequencies');
    }
};
