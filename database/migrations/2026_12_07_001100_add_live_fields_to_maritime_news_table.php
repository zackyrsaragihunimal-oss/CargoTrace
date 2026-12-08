<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('maritime_news', function (Blueprint $table) {
            $table->string('guid', 500)->nullable()->after('url_hash');
            $table->char('guid_hash', 64)->nullable()->unique()->after('guid');
            $table->string('image_url', 500)->nullable()->after('summary');
            $table->json('raw_categories')->nullable()->after('category');
        });

        // Non-destructively backfill guid and guid_hash on existing articles.
        DB::table('maritime_news')
            ->whereNull('guid_hash')
            ->orderBy('id')
            ->chunkById(100, function ($rows): void {
                foreach ($rows as $row) {
                    DB::table('maritime_news')
                        ->where('id', $row->id)
                        ->update([
                            'guid' => $row->article_url,
                            'guid_hash' => $row->url_hash,
                        ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('maritime_news', function (Blueprint $table) {
            $table->dropUnique(['guid_hash']);
            $table->dropColumn(['guid', 'guid_hash', 'image_url', 'raw_categories']);
        });
    }
};
