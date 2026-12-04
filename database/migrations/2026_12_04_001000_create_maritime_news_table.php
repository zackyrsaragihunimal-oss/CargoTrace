<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('maritime_news', function (Blueprint $table) {
            $table->id();
            $table->string('source_name', 100)->index();
            $table->string('source_url', 500);
            $table->string('article_url', 500);
            $table->char('url_hash', 64)->unique();
            $table->string('title', 255);
            $table->text('summary')->nullable();
            $table->string('category', 40)->default('GENERAL')->index();
            $table->foreignId('port_id')->nullable()->constrained('locations')->nullOnDelete();
            $table->json('port_tags')->nullable();
            $table->dateTime('published_at')->nullable()->index();
            $table->dateTime('fetched_at');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('maritime_news');
    }
};
