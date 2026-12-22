<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('material_receipts', function (Blueprint $table) {
            $table->id();
            $table->string('delivery_note_number')->unique()->comment('Szállítólevél száma');
            $table->foreignId('partner_id')->constrained()->comment('Beszállító');
            $table->string('receiver_name')->comment('Beérkeztető neve');
            $table->date('received_at');
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('material_receipts');
    }
};
