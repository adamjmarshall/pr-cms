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
        Schema::table('cms_news_posts', function (Blueprint $table) {
            $table->foreignId('category_id')->nullable()->constrained('cms_news_categories')->restrictOnDelete();
            $table->string('author')->nullable();
            $table->json('lead_photo')->nullable();
            $table->longText('content')->nullable();
            $table->string('film_url', 2048)->nullable();
            $table->string('link_url', 2048)->nullable();
            $table->timestamp('lead_chosen_at')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('cms_news_posts', function (Blueprint $table) {
            $table->dropConstrainedForeignId('category_id');
            $table->dropColumn(['author', 'lead_photo', 'content', 'film_url', 'link_url', 'lead_chosen_at']);
        });
    }
};
