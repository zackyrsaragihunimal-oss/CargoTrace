<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            $table->foreignId('voyage_id')->nullable()->after('shipment_id')->constrained('voyages')->nullOnDelete();
            $table->foreignId('vessel_id')->nullable()->after('voyage_id')->constrained('vessels')->nullOnDelete();
            $table->foreignId('container_id')->nullable()->after('vessel_id')->constrained('containers')->nullOnDelete();
            $table->string('milestone_code', 50)->nullable()->after('event_type')->index();
        });
    }

    public function down(): void
    {
        Schema::table('tracking_events', function (Blueprint $table) {
            $table->dropConstrainedForeignId('container_id');
            $table->dropConstrainedForeignId('vessel_id');
            $table->dropConstrainedForeignId('voyage_id');
            $table->dropIndex(['milestone_code']);
            $table->dropColumn('milestone_code');
        });
    }
};
