<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vessel_positions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('vessel_id')->constrained('vessels')->cascadeOnDelete();
            $table->foreignId('voyage_id')->nullable()->constrained('voyages')->nullOnDelete();
            $table->decimal('latitude', 10, 7);
            $table->decimal('longitude', 10, 7);
            $table->decimal('speed_knots', 5, 2)->nullable();
            $table->decimal('course_deg', 5, 2)->nullable();
            $table->unsignedSmallInteger('heading_deg')->nullable();
            $table->string('nav_status', 60)->nullable();
            $table->string('source_provider', 40)->default('MOCK_AIS')->index();
            $table->string('feed_status', 20)->default('UNAVAILABLE')->index();
            $table->boolean('is_mock')->default(true);
            $table->dateTime('observed_at')->index();
            $table->dateTime('fetched_at');
            $table->json('raw_payload')->nullable();
            $table->timestamps();

            $table->index(['vessel_id', 'observed_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vessel_positions');
    }
};
