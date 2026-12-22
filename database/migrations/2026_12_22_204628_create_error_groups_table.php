<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('error_groups', function (Blueprint $table) {
            $table->id();
            $table->string('code', 10)->unique()->comment('Hibacsoport kód, pl. ESZ');
            $table->string('name')->comment('Gépcsalád megnevezése, pl. Eszterga');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('error_groups');
    }
};
