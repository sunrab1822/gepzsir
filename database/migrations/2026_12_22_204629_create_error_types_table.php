<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_types', function (Blueprint $table) {
            $table->id();
            $table->foreignId('error_group_id')->constrained()->cascadeOnDelete();
            $table->string('code', 20)->comment('Hibakód, pl. F001');
            $table->string('name')->comment('Hibajelenség megnevezése');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_types');
    }
};
