<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('news_posts', function (Blueprint $table) {
            $table->id();
            $table->string('source');
            $table->string('external_id');
            $table->string('title')->nullable();
            $table->text('body');
            $table->string('url');
            $table->string('image_url')->nullable();
            $table->unsignedSmallInteger('reading_minutes')->nullable();
            $table->timestamp('published_at');
            $table->timestamps();

            $table->unique(['source', 'external_id']);
            $table->index(['source', 'published_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('news_posts');
    }
};
