<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Home-screen slides (mobile app carousel), managed in admin → Banners. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('title', 80);
            $table->string('subtitle', 160)->nullable();
            $table->string('cta_label', 30)->nullable();
            $table->string('link_type', 20)->default('none'); // none | category | product | url
            $table->string('link_value')->nullable();
            $table->string('image_path')->nullable();          // media disk; optional (theme-only slide)
            $table->string('theme', 10)->default('dark');      // dark | brand | light
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('ends_at')->nullable();
            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->index(['is_active', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
