<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('articles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('content_kind', 30)->default('artikel'); // artikel|edukasi|sirah
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->text('excerpt');
            $table->longText('body');
            $table->unsignedSmallInteger('reading_minutes')->nullable();
            $table->string('featured_image_path', 500)->nullable();
            $table->string('featured_image_alt', 255)->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->string('status', 20)->default('draft'); // draft|published|archived
            $table->text('review_note')->nullable(); // internal editorial; tidak diekspos ke publik
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at'], 'articles_status_published_idx');
            $table->index(['content_kind', 'status', 'published_at'], 'articles_kind_status_idx');
        });

        Schema::create('hadiths', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200)->nullable();
            $table->string('slug', 220)->unique();
            // Teks Arab verbatim UTF-8 (utf8mb4); jangan dinormalisasi atau di-strip_tags
            $table->text('arabic_text');
            $table->text('translation')->nullable();
            $table->text('transliteration')->nullable();
            $table->string('narrator', 180)->nullable();
            $table->string('collection_name', 180);
            $table->string('reference_number', 80)->nullable();
            $table->string('grading', 100)->nullable();
            $table->string('verification_status', 30)->default('unreviewed'); // unreviewed|reviewed|needs_correction
            $table->text('editor_note')->nullable(); // internal editorial; tidak diekspos ke publik
            $table->boolean('is_featured')->default(false)->index();
            $table->string('status', 20)->default('draft'); // draft|published|archived
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'verification_status', 'published_at'], 'hadiths_pub_ver_idx');
            $table->index('collection_name', 'hadiths_collection_idx');
        });

        Schema::create('study_events', function (Blueprint $table) {
            $table->id();
            $table->string('title', 200);
            $table->string('slug', 220)->unique();
            $table->longText('description');
            $table->string('speaker', 180)->nullable();
            $table->string('organizer', 180)->nullable();
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            // dateTime dipakai agar aman terhadap batas TIMESTAMP dan konversi zona waktu implisit
            $table->dateTime('starts_at');
            $table->dateTime('ends_at')->nullable();
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->string('location_text', 255)->nullable();
            $table->string('registration_url', 500)->nullable();
            $table->string('cover_image_path', 500)->nullable();
            $table->string('cover_image_alt', 255)->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->string('status', 20)->default('draft'); // draft|published|archived
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at'], 'study_events_status_pub_idx');
            $table->index(['status', 'starts_at'], 'study_events_status_start_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('study_events');
        Schema::dropIfExists('hadiths');
        Schema::dropIfExists('articles');
    }
};
