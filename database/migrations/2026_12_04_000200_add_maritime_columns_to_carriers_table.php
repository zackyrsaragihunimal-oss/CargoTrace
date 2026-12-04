<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('carriers', function (Blueprint $table) {
            $table->string('carrier_type', 30)->default('MARITIME')->after('name')->index();
            $table->string('scac_code', 12)->nullable()->after('code');
            $table->string('country', 100)->nullable()->after('website');
        });
    }

    public function down(): void
    {
        Schema::table('carriers', function (Blueprint $table) {
            $table->dropIndex(['carrier_type']);
            $table->dropColumn(['carrier_type', 'scac_code', 'country']);
        });
    }
};
