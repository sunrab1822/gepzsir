<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parts', function (Blueprint $table) {
            $table->id();
            $table->string('item_number', 60)->unique()->comment('Cikkszám');
            $table->string('name')->comment('Megnevezés');
            $table->string('category')->nullable();
            $table->string('type')->nullable();
            $table->string('unit', 10)->default('db')->comment('Mértékegység');
            $table->decimal('unit_price', 12, 2)->default(0)->comment('Egységár');
            $table->string('currency', 3)->default('HUF');
            $table->foreignId('partner_id')->nullable()->constrained()->nullOnDelete()->comment('Beszállító');
            $table->decimal('stock', 12, 2)->default(0)->comment('Készlet');
            $table->decimal('on_order_qty', 12, 2)->default(0)->comment('Rendelés alatt');
            $table->decimal('reorder_level', 12, 2)->default(0)->comment('Újrarendelési szint');
            $table->boolean('stock_controlled')->default(false)->comment('Kontrolálva');
            $table->boolean('not_orderable')->default(false)->comment('Nem rendelhető');
            $table->string('storage_location')->nullable()->comment('Raktárhely');
            $table->string('image')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parts');
    }
};
