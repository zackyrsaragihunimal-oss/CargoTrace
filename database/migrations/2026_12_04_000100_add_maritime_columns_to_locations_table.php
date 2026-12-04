<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->string('unlocode', 10)->nullable()->after('code')->index();
            $table->boolean('is_sea_port')->default(true)->after('location_type')->index();
            $table->string('port_category', 30)->nullable()->after('is_sea_port')->index();
            $table->unsignedSmallInteger('berth_count')->nullable()->after('port_category');
            $table->decimal('max_draft_meters', 5, 2)->nullable()->after('berth_count');
            $table->string('timezone', 64)->nullable()->default('Asia/Jakarta')->after('longitude');
        });
    }

    public function down(): void
    {
        Schema::table('locations', function (Blueprint $table) {
            $table->dropIndex(['unlocode']);
            $table->dropIndex(['is_sea_port']);
            $table->dropIndex(['port_category']);
            $table->dropColumn([
                'unlocode',
                'is_sea_port',
                'port_category',
                'berth_count',
                'max_draft_meters',
                'timezone',
            ]);
        });
    }
};
