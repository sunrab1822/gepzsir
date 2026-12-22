<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employees', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable()->comment('Megszólítás');
            $table->string('group_name')->nullable()->comment('Csoport');
            $table->string('position')->nullable()->comment('Beosztás');
            $table->foreignId('specialization_id')->nullable()->comment('Szakirány');
            $table->boolean('is_lead')->default(false)->comment('Vezető');
            $table->date('hired_at')->nullable()->comment('Belépés');
            $table->string('work_phone')->nullable();
            $table->string('work_email')->nullable();
            $table->string('address')->nullable();
            $table->string('phone')->nullable();
            $table->string('email')->nullable();
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employees');
    }
};
