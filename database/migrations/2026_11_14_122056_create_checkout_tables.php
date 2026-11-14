<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->unsignedInteger('base_cost');    // ongkir kg pertama (Rp)
            $table->unsignedInteger('cost_per_kg');  // tambahan tiap kg berikutnya (Rp)
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_number')->unique();
            $table->foreignId('user_id')->constrained()->restrictOnDelete();
            $table->string('recipient_name');
            $table->string('phone', 20);
            $table->text('address');
            $table->string('city');
            $table->string('province');
            $table->string('postal_code', 10);
            $table->string('courier');                 // nama kurir (salinan saat checkout)
            $table->unsignedInteger('shipping_cost');
            $table->unsignedInteger('subtotal');
            $table->unsignedInteger('total');
            $table->string('status')->default('pending');               // pending, paid, cancelled, expired
            $table->string('shipping_status')->default('not_shipped');  // not_shipped, packed, shipped, delivered
            $table->string('tracking_number')->nullable();              // nomor resi
            $table->timestamps();
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_variant_id')->nullable()->constrained()->nullOnDelete();
            $table->string('product_name');   // salinan, supaya riwayat tidak berubah kalau produk diedit
            $table->string('flavor');
            $table->unsignedInteger('price');
            $table->unsignedInteger('quantity');
            $table->unsignedInteger('subtotal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
        Schema::dropIfExists('couriers');
    }
};