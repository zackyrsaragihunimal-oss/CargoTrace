<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('containers', function (Blueprint $table) {
            $table->id();
            $table->string('container_number', 20)->unique();
            $table->foreignId('shipment_id')->nullable()->constrained('shipments')->nullOnDelete();
            $table->foreignId('voyage_id')->nullable()->constrained('voyages')->nullOnDelete();
            $table->string('size_type', 20)->default('40HC')->index();
            $table->string('seal_number', 50)->nullable();
            $table->decimal('tare_weight_kg', 10, 2)->nullable();
            $table->decimal('max_payload_kg', 10, 2)->nullable();
            $table->decimal('cargo_weight_kg', 10, 2)->nullable();
            $table->decimal('volume_cbm', 10, 3)->nullable();
            $table->decimal('temperature_c', 5, 2)->nullable();
            $table->boolean('is_reefer')->default(false);
            $table->boolean('is_hazmat')->default(false);
            $table->string('status', 30)->default('STUFFED')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('containers');
    }
};
