<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('voyages', function (Blueprint $table) {
            $table->id();
            $table->string('voyage_number', 50)->unique();
            $table->foreignId('vessel_id')->constrained('vessels')->restrictOnDelete();
            $table->foreignId('carrier_id')->constrained('carriers')->restrictOnDelete();
            $table->foreignId('origin_port_id')->constrained('locations')->restrictOnDelete();
            $table->foreignId('destination_port_id')->constrained('locations')->restrictOnDelete();
            $table->string('service_lane', 120)->nullable();
            $table->dateTime('scheduled_departure_at');
            $table->dateTime('scheduled_arrival_at');
            $table->dateTime('estimated_arrival_at')->nullable();
            $table->dateTime('actual_departure_at')->nullable();
            $table->dateTime('actual_arrival_at')->nullable();
            $table->string('status', 30)->default('SCHEDULED')->index();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->index(['vessel_id', 'scheduled_departure_at']);
        });

        Schema::create('voyage_stops', function (Blueprint $table) {
            $table->id();
            $table->foreignId('voyage_id')->constrained('voyages')->cascadeOnDelete();
            $table->foreignId('port_id')->constrained('locations')->restrictOnDelete();
            $table->unsignedSmallInteger('stop_order');
            $table->string('stop_type', 20)->default('TRANSIT');
            $table->dateTime('scheduled_arrival_at')->nullable();
            $table->dateTime('scheduled_departure_at')->nullable();
            $table->dateTime('actual_arrival_at')->nullable();
            $table->dateTime('actual_departure_at')->nullable();
            $table->string('status', 30)->default('PLANNED');
            $table->timestamps();

            $table->unique(['voyage_id', 'stop_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('voyage_stops');
        Schema::dropIfExists('voyages');
    }
};
