<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Catalogue, Suppliers, Inventory and Compliance modules.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('icon')->nullable();
            $table->string('regulatory_class')->default('STANDARD');
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['parent_id', 'sort_order']);
        });

        Schema::create('brands', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('logo_path')->nullable();
            $table->string('website')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('registration_number')->nullable();
            $table->string('contact_name')->nullable();
            $table->string('email')->nullable();
            $table->string('phone', 32)->nullable();
            $table->text('address')->nullable();
            $table->char('country', 2)->default('NG');
            $table->boolean('is_verified')->default(false);
            $table->timestamp('verified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('sku')->unique();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('short_description', 500)->nullable();
            $table->text('description')->nullable();
            $table->foreignUuid('category_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('brand_id')->nullable()->constrained()->nullOnDelete();
            $table->string('model')->nullable();

            // Sourcing
            $table->string('source')->default('NEMTEK_OWNED');
            $table->foreignUuid('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('fulfillment_method')->default('NEMTEK_WAREHOUSE');

            // Money — fixed precision only
            $table->decimal('cost_price', 14, 2)->default(0);
            $table->decimal('price', 14, 2);
            $table->decimal('compare_at_price', 14, 2)->nullable();
            $table->char('currency', 3)->default('NGN');

            // Inventory
            $table->unsignedInteger('stock_quantity')->default(0);
            $table->unsignedInteger('reserved_quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(5);
            $table->string('availability')->default('UNVERIFIED');
            $table->unsignedSmallInteger('lead_time_days')->nullable();

            // Warranty
            $table->unsignedSmallInteger('warranty_months')->nullable();
            $table->text('warranty_terms')->nullable();

            // Compliance & publication
            $table->string('regulatory_class')->default('STANDARD');
            $table->string('compliance_status')->default('NOT_REQUIRED');
            $table->string('publication_status')->default('DRAFT');
            $table->timestamp('published_at')->nullable();

            // Merchandising
            $table->boolean('is_featured')->default(false);
            $table->string('badge')->nullable();
            $table->decimal('rating_average', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);

            $table->foreignUuid('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignUuid('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['publication_status', 'category_id']);
            $table->index(['availability']);
            $table->index(['is_featured']);
            $table->index(['price']);
        });

        Schema::create('product_images', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('path');
            $table->string('type')->default('image'); // image | video
            $table->string('alt')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::create('product_specifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('group')->nullable();
            $table->string('name');
            $table->string('value');
            $table->string('unit')->nullable();
            $table->boolean('is_filterable')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['name', 'value']);
        });

        Schema::create('supplier_products', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('supplier_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('supplier_sku')->nullable();
            $table->decimal('procurement_cost', 14, 2);
            $table->char('currency', 3)->default('NGN');
            $table->unsignedSmallInteger('lead_time_days')->nullable();
            $table->unsignedInteger('available_quantity')->nullable();
            $table->boolean('image_use_authorized')->default(false);
            $table->boolean('spec_use_authorized')->default(false);
            $table->timestamp('availability_verified_at')->nullable();
            $table->foreignUuid('verified_by')->nullable()->constrained('users')->nullOnDelete();
            $table->text('fulfillment_arrangement')->nullable();
            $table->timestamps();

            $table->unique(['supplier_id', 'product_id']);
        });

        Schema::create('inventory_movements', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // RECEIPT, ADJUSTMENT, RESERVATION, RELEASE, SALE, RETURN
            $table->integer('quantity'); // signed delta
            $table->unsignedInteger('balance_after');
            $table->nullableUuidMorphs('reference');
            $table->string('reason')->nullable();
            $table->foreignUuid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'created_at']);
        });

        Schema::create('regulatory_documents', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->string('type'); // IMPORT_PERMIT, END_USER_CERTIFICATE, LICENSE, OTHER
            $table->string('title');
            $table->string('document_number')->nullable();
            $table->string('file_path');
            $table->date('issued_at')->nullable();
            $table->date('expires_at')->nullable();
            $table->string('status')->default('PENDING'); // PENDING, VERIFIED, REJECTED
            $table->foreignUuid('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('product_approvals', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('reviewer_id')->constrained('users')->restrictOnDelete();
            $table->string('decision'); // APPROVED | REJECTED
            $table->text('reason');
            $table->date('valid_until')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['product_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('product_approvals');
        Schema::dropIfExists('regulatory_documents');
        Schema::dropIfExists('inventory_movements');
        Schema::dropIfExists('supplier_products');
        Schema::dropIfExists('product_specifications');
        Schema::dropIfExists('product_images');
        Schema::dropIfExists('products');
        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('brands');
        Schema::dropIfExists('categories');
    }
};
