<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained()->cascadeOnDelete();
            $table->json('items'); // "productId-variationId" => jumlah. Harga TIDAK disimpan.
            $table->timestamps();
        });

        // Mirror pesanan WooCommerce.
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->uuid()->unique();
            $table->unsignedBigInteger('wc_order_id')->nullable()->unique();
            $table->string('number', 30)->nullable()->index();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('email')->index();
            $table->string('status', 20)->index();
            $table->boolean('needs_attention')->default(false)->index();
            $table->string('locale', 2)->default('id');
            // Mata uang & jumlah yang ditagihkan; katalog dan WooCommerce selalu IDR.
            $table->string('currency', 3);
            $table->decimal('total', 14, 2);
            $table->decimal('exchange_rate', 16, 6)->default(1);
            $table->unsignedBigInteger('subtotal_idr');
            $table->unsignedBigInteger('shipping_idr');
            $table->unsignedBigInteger('discount_idr')->default(0);
            $table->unsignedBigInteger('total_idr');
            $table->unsignedInteger('points_redeemed')->default(0);
            $table->json('address');
            $table->string('payment_method', 20);
            $table->timestamp('paid_at')->nullable()->index();
            $table->timestamps();
            $table->index('created_at');
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('product_id');
            $table->unsignedBigInteger('variation_id')->default(0);
            $table->string('name');
            $table->string('variant')->default('');
            $table->string('sku', 100)->default('');
            $table->unsignedInteger('quantity');
            $table->unsignedBigInteger('price_idr');
            $table->index(['product_id', 'variation_id']);
        });

        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('provider', 20);
            $table->string('provider_ref', 191);
            $table->string('capture_ref', 191)->nullable()->index();
            $table->string('status', 20)->default('pending');
            $table->string('currency', 3);
            $table->decimal('amount', 14, 2);
            $table->string('redirect_url', 500)->nullable();
            $table->timestamps();
            $table->unique(['provider', 'provider_ref']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('carts');
    }
};
