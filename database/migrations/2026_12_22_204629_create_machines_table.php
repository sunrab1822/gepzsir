<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('machines', function (Blueprint $table) {
            $table->id();
            $table->string('asset_number', 50)->unique()->comment('Leltári szám / egyedi azonosító');
            $table->string('type')->nullable()->comment('Géptípus');
            $table->string('name')->comment('Megnevezés');
            $table->string('manufacturer')->nullable()->comment('Gyártó');
            $table->string('manufacturer_details')->nullable();
            $table->string('serial_number')->nullable()->comment('Gyártási szám');
            $table->string('production_year', 4)->nullable()->comment('Gyártási év');
            $table->date('purchased_at')->nullable()->comment('Beszerzés ideje');
            $table->date('commissioned_at')->nullable()->comment('Üzembe helyezés ideje');
            $table->string('warranty')->nullable()->comment('Garancia');
            $table->string('plant')->nullable()->comment('Üzem');
            $table->string('plant_unit')->nullable()->comment('Üzemegység');
            $table->string('cost_center')->nullable()->comment('Költséghely');
            $table->foreignId('error_group_id')->nullable()->constrained()->nullOnDelete();
            $table->boolean('maintenance_planned')->default(true)->comment('Karbantartás tervezendő');
            $table->smallInteger('planning_offset')->default(0)->comment('Tervezési offset hetekben');
            $table->unsignedSmallInteger('performance_alert_percent')->default(80)->comment('Teljesítményciklus előjelzés %');
            $table->date('inspection_at')->nullable()->comment('Gépvizsgálat');
            $table->date('touch_protection_at')->nullable()->comment('Érintésvédelem');
            $table->date('custom_date1')->nullable();
            $table->date('custom_date2')->nullable();
            $table->string('image')->nullable()->comment('Gép képe');
            $table->text('notes')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('machines');
    }
};
