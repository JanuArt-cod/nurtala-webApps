<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('articles', function (Blueprint $table) {
            $table->string('youtube_url', 500)->nullable()->after('featured_image_alt');
            $table->string('youtube_video_id', 20)->nullable()->after('youtube_url');
            // Izinkan body kosong untuk konten mode "Video YouTube saja"
            $table->longText('body')->nullable()->change();

            $table->index('youtube_video_id', 'articles_youtube_video_id_idx');
        });
    }

    public function down(): void
    {
        if (DB::table('articles')->whereNull('body')->exists()) {
            throw new RuntimeException(
                'Rollback dibatalkan: masih ada data articles dengan body NULL. Isi atau backup terlebih dahulu sebelum mengembalikan body menjadi NOT NULL.'
            );
        }

        Schema::table('articles', function (Blueprint $table) {
            $table->dropIndex('articles_youtube_video_id_idx');
            $table->dropColumn(['youtube_url', 'youtube_video_id']);
            $table->longText('body')->nullable(false)->change();
        });
    }
};