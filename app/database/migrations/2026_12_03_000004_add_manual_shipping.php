<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->string('role', 20)->default('customer'));
        Schema::table('orders', function (Blueprint $table) {
            $table->string('shipping_courier', 40)->nullable();
            $table->string('tracking_number', 60)->nullable();
            $table->date('pickup_date')->nullable();
        });
        // Disalin saat pesanan dibuat: yang diminta portal kurir tidak ikut berubah bila produk diedit.
        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('weight_kg', 8, 3)->nullable();
            $table->string('dimensions', 60)->default('');
        });
    }

    public function down(): void
    {
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
        Schema::table('orders', fn (Blueprint $table) => $table->dropColumn(['shipping_courier', 'tracking_number', 'pickup_date']));
        Schema::table('order_items', fn (Blueprint $table) => $table->dropColumn(['weight_kg', 'dimensions']));
    }
};
