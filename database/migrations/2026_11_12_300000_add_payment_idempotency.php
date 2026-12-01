<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Double-charge protection:
 *  - idempotency_keys: replay the first response when a client retries a
 *    checkout / pay / refund request with the same Idempotency-Key.
 *  - payments.is_duplicate: a second successful payment for an order that was
 *    already paid; it is refunded automatically.
 *  - refunds.requested_by nullable: automatic (system) refunds have no staff actor.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('idempotency_keys', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->string('key', 100);
            $table->string('route', 120);
            $table->char('request_hash', 64);
            $table->unsignedSmallInteger('response_status')->nullable();
            $table->json('response_headers')->nullable();
            $table->longText('response_body')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'key']);
            $table->index('created_at');
        });

        Schema::table('payments', function (Blueprint $table) {
            $table->boolean('is_duplicate')->default(false)->after('status');
        });

        Schema::table('refunds', function (Blueprint $table) {
            $table->foreignUuid('requested_by')->nullable()->change();
            $table->boolean('is_automatic')->default(false)->after('reason');
        });
    }

    public function down(): void
    {
        Schema::table('refunds', fn (Blueprint $table) => $table->dropColumn('is_automatic'));
        Schema::table('payments', fn (Blueprint $table) => $table->dropColumn('is_duplicate'));
        Schema::dropIfExists('idempotency_keys');
    }
};
