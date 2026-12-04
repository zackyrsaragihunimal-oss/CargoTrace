<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('manifests', function (Blueprint $table) {
            $table->id();
            $table->string('manifest_number', 60)->unique();
            $table->foreignId('shipment_id')->constrained('shipments')->cascadeOnDelete();
            $table->foreignId('voyage_id')->nullable()->constrained('voyages')->nullOnDelete();
            $table->string('bill_of_lading_number', 60)->nullable()->index();
            $table->string('shipper_name', 150)->nullable();
            $table->string('consignee_name', 150)->nullable();
            $table->string('notify_party', 150)->nullable();
            $table->string('customs_status', 30)->default('DRAFT')->index();
            $table->unsignedInteger('total_packages')->default(0);
            $table->decimal('gross_weight_kg', 12, 3)->default(0);
            $table->decimal('total_volume_cbm', 12, 3)->default(0);
            $table->dateTime('issued_at')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('shipment_items', function (Blueprint $table) {
            $table->foreignId('container_id')->nullable()->after('shipment_id')->constrained('containers')->nullOnDelete();
            $table->foreignId('manifest_id')->nullable()->after('container_id')->constrained('manifests')->nullOnDelete();
            $table->string('hs_code', 20)->nullable()->after('item_name');
            $table->string('package_type', 40)->nullable()->after('quantity');
        });
    }

    public function down(): void
    {
        Schema::table('shipment_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('manifest_id');
            $table->dropConstrainedForeignId('container_id');
            $table->dropColumn(['hs_code', 'package_type']);
        });

        Schema::dropIfExists('manifests');
    }
};
