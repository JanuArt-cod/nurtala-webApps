<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('kebaikan_banners', function (Blueprint $table) {
            $table->id();
            $table->string('label', 60)->nullable();
            $table->string('title', 160)->nullable();
            $table->string('subtitle', 280)->nullable();
            // Hanya raster lokal (jpg/jpeg/png/webp), validasi MIME di server saat Fase 6
            $table->string('image_path', 500);
            $table->string('image_alt', 255);
            // Opsional: bila NULL, banner tampil statis dan tidak dapat diklik
            $table->string('youtube_url', 500)->nullable();
            $table->string('youtube_video_id', 20)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft'); // draft|published|archived
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'sort_order'], 'kebaikan_banners_status_sort_idx');
            $table->index(['status', 'starts_at', 'ends_at'], 'kebaikan_banners_schedule_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('kebaikan_banners');
    }
};