<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('article_category', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->primary(['article_id', 'category_id']);
        });

        Schema::create('article_tag', function (Blueprint $table) {
            $table->foreignId('article_id')->constrained('articles')->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained('tags')->cascadeOnDelete();
            $table->primary(['article_id', 'tag_id']);
        });

        Schema::create('hadith_category', function (Blueprint $table) {
            $table->foreignId('hadith_id')->constrained('hadiths')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->primary(['hadith_id', 'category_id']);
        });

        Schema::create('study_event_category', function (Blueprint $table) {
            $table->foreignId('study_event_id')->constrained('study_events')->cascadeOnDelete();
            $table->foreignId('category_id')->constrained('categories')->cascadeOnDelete();
            $table->primary(['study_event_id', 'category_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_event_category');
        Schema::dropIfExists('hadith_category');
        Schema::dropIfExists('article_tag');
        Schema::dropIfExists('article_category');
    }
};
