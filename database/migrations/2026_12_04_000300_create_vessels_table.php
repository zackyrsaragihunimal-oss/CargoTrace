<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessels', function (Blueprint $table) {
            $table->id();
            $table->string('imo_number', 20)->unique();
            $table->string('mmsi', 20)->nullable()->unique();
            $table->string('call_sign', 20)->nullable();
            $table->string('name', 150)->index();
            $table->string('vessel_type', 50)->default('CONTAINER_SHIP')->index();
            $table->string('flag_country', 100)->nullable();
            $table->char('flag_code', 2)->nullable();
            $table->foreignId('carrier_id')->nullable()->constrained('carriers')->nullOnDelete();
            $table->unsignedInteger('capacity_teu')->nullable();
            $table->decimal('deadweight_tonnage', 12, 2)->nullable();
            $table->decimal('service_speed_knots', 5, 2)->nullable();
            $table->string('operational_status', 30)->default('ACTIVE')->index();
            $table->boolean('is_active')->default(true)->index();
            $table->text('notes')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessels');
    }
};
