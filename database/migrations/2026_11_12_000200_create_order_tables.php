<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Orders, Payments & Refunds, Fulfillment modules (PRD Phase 4).
 * Order, payment and fulfillment states are deliberately independent.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference')->unique();
            $table->foreignUuid('user_id')->constrained()->restrictOnDelete();
            $table->string('status')->default('PENDING_PAYMENT');
            $table->string('payment_status')->default('PENDING');
            $table->char('currency', 3)->default('NGN');
            $table->decimal('subtotal', 14, 2);
            $table->decimal('discount_total', 14, 2)->default(0);
            $table->decimal('delivery_fee', 14, 2)->default(0);
            $table->decimal('total', 14, 2);
            $table->decimal('refunded_total', 14, 2)->default(0);
            $table->json('shipping_address');
            $table->string('contact_email');
            $table->string('contact_phone', 32)->nullable();
            $table->text('customer_notes')->nullable();
            $table->boolean('requires_compliance_check')->default(false);
            $table->timestamp('reserved_until')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
            $table->index(['status', 'reserved_until']);
        });

        Schema::create('fulfillments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('reference')->unique();
            $table->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $table->string('source'); // NEMTEK_OWNED | THIRD_PARTY_SOURCED
            $table->foreignUuid('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status')->default('PENDING');
            $table->foreignUuid('assigned_to')->nullable()->constrained('users')->nullOnDelete();
            $table->string('carrier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('fulfillment_id')->nullable()->constrained()->nullOnDelete();
            // Snapshots — the order must not change if the product does later.
            $table->string('sku');
            $table->string('name');
            $table->string('source');
            $table->foreignUuid('supplier_id')->nullable()->constrained()->nullOnDelete();
            $table->string('regulatory_class')->default('STANDARD');
            $table->decimal('unit_price', 14, 2);
            $table->unsignedInteger('quantity');
            $table->decimal('line_total', 14, 2);
            $table->timestamps();
        });

        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable();
            $table->string('to_status');
            $table->foreignUuid('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('source')->default('user'); // user | system | gateway
            $table->string('note')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['order_id', 'created_at']);
        });

        Schema::create('inventory_reservations', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('product_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('quantity');
            $table->string('status')->default('ACTIVE');
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index(['status', 'expires_at']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained()->restrictOnDelete();
            $table->string('provider');
            $table->string('reference')->unique();                    // ours, sent to gateway
            $table->string('gateway_reference')->nullable()->unique(); // gateway's transaction id
            $table->decimal('amount', 14, 2);
            $table->char('currency', 3)->default('NGN');
            $table->string('status')->default('PENDING');
            $table->string('channel')->nullable();
            $table->text('authorization_url')->nullable();
            $table->json('gateway_response')->nullable();
            $table->string('failure_reason')->nullable();
            $table->timestamp('verified_at')->nullable();
            $table->timestamps();

            $table->index(['order_id', 'status']);
        });

        // Webhook log — the unique key makes duplicate deliveries a no-op (PRD §13.8).
        Schema::create('payment_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('provider');
            $table->string('event_key');
            $table->string('event_type')->nullable();
            $table->string('reference')->nullable()->index();
            $table->json('payload');
            $table->timestamp('processed_at')->nullable();
            $table->string('result')->nullable();
            $table->timestamps();

            $table->unique(['provider', 'event_key']);
        });

        Schema::create('refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payment_id')->constrained()->restrictOnDelete();
            $table->foreignUuid('order_id')->constrained()->restrictOnDelete();
            $table->decimal('amount', 14, 2);
            $table->string('reason');
            $table->string('status')->default('PENDING');
            $table->string('gateway_reference')->nullable();
            $table->json('gateway_response')->nullable();
            $table->foreignUuid('requested_by')->constrained('users')->restrictOnDelete();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refunds');
        Schema::dropIfExists('payment_events');
        Schema::dropIfExists('payments');
        Schema::dropIfExists('inventory_reservations');
        Schema::dropIfExists('order_status_histories');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('fulfillments');
        Schema::dropIfExists('orders');
    }
};
