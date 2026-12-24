<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->text('description')->nullable();
            $table->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0)->index();
            $table->timestamps();
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->string('name', 80);
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('source_references', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            $table->string('publisher', 180)->nullable();
            $table->string('author', 180)->nullable();
            $table->string('source_type', 40)->index(); // book|official_website|journal|api|audio|other
            $table->string('url', 500)->nullable();
            $table->string('identifier', 120)->nullable(); // ISBN / nomor kitab / DOI
            $table->date('accessed_at')->nullable();
            $table->text('license_note')->nullable();
            $table->string('attribution_text', 500)->nullable();
            $table->string('verification_status', 30)->default('unreviewed')->index(); // unreviewed|reviewed|needs_correction
            $table->foreignId('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();
        });

        Schema::create('content_source', function (Blueprint $table) {
            $table->id();
            $table->string('content_type', 40); // article|hadith|study_event
            $table->unsignedBigInteger('content_id');
            // restrictOnDelete menjaga agar sumber yang dirujuk konten tidak terhapus diam-diam
            $table->foreignId('source_reference_id')->constrained('source_references')->restrictOnDelete();
            $table->string('relationship_note', 255)->nullable();
            $table->timestamps();

            $table->unique(['content_type', 'content_id', 'source_reference_id'], 'content_source_unique');
            $table->index(['content_type', 'content_id'], 'content_source_lookup_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('content_source');
        Schema::dropIfExists('source_references');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('categories');
    }
};
