<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->unsignedInteger('width')->nullable()->after('alt');
            $table->unsignedInteger('height')->nullable()->after('width');
            $table->unsignedInteger('bytes')->nullable()->after('height');
            $table->foreignUuid('uploaded_by')->nullable()->after('is_primary')->constrained('users')->nullOnDelete();
        });

        Schema::table('regulatory_documents', function (Blueprint $table) {
            $table->string('original_name')->nullable()->after('file_path');
            $table->string('mime', 100)->nullable()->after('original_name');
            $table->unsignedInteger('bytes')->nullable()->after('mime');
        });
    }

    public function down(): void
    {
        Schema::table('product_images', function (Blueprint $table) {
            $table->dropConstrainedForeignId('uploaded_by');
            $table->dropColumn(['width', 'height', 'bytes']);
        });
        Schema::table('regulatory_documents', function (Blueprint $table) {
            $table->dropColumn(['original_name', 'mime', 'bytes']);
        });
    }
};
