<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('home_banners', function (Blueprint $table): void {
            $table->id();
            $table->string('label', 80)->nullable();
            $table->string('title', 160);
            $table->text('subtitle')->nullable();
            $table->string('image_mobile_path', 255)->nullable();
            $table->string('image_desktop_path', 255)->nullable();
            $table->string('image_alt', 255)->nullable();
            $table->string('focal_point_mobile', 32)->default('center center');
            $table->string('focal_point_desktop', 32)->default('center center');
            $table->string('cta_label', 80)->nullable();
            $table->string('cta_type', 20)->default('none');
            $table->string('cta_target', 500)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->string('status', 20)->default('draft');
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['status', 'starts_at', 'ends_at', 'sort_order'], 'home_banners_active_sort_idx');
            $table->index('sort_order', 'home_banners_sort_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('home_banners');
    }
};
