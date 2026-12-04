<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->string('booking_reference', 60)->nullable()->unique()->after('shipment_number');
            $table->foreignId('voyage_id')->nullable()->after('carrier_id')->constrained('voyages')->nullOnDelete();
            $table->foreignId('vessel_id')->nullable()->after('voyage_id')->constrained('vessels')->nullOnDelete();
            $table->string('bill_of_lading_number', 60)->nullable()->after('booking_reference')->index();
            $table->string('incoterms', 20)->nullable()->after('cargo_type');
            $table->string('shipping_mode', 20)->default('FCL')->after('incoterms')->index();
            $table->unsignedSmallInteger('container_count')->default(0)->after('shipping_mode');
            $table->text('maritime_notes')->nullable()->after('current_status');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table) {
            $table->dropConstrainedForeignId('vessel_id');
            $table->dropConstrainedForeignId('voyage_id');
            $table->dropUnique(['booking_reference']);
            $table->dropIndex(['bill_of_lading_number']);
            $table->dropIndex(['shipping_mode']);
            $table->dropColumn([
                'booking_reference',
                'bill_of_lading_number',
                'incoterms',
                'shipping_mode',
                'container_count',
                'maritime_notes',
            ]);
        });
    }
};
