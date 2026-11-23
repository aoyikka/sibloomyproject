<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_code')->unique();
            $table->string('customer_name');
            $table->string('whatsapp_number', 32);
            $table->date('pickup_date');
            $table->time('pickup_time');
            $table->decimal('subtotal', 12, 2);
            $table->decimal('total', 12, 2);
            $table->enum('status', [
                'pending_confirmation',
                'confirmed',
                'processing',
                'ready_for_pickup',
                'completed',
                'cancelled',
            ])->default('pending_confirmation');
            $table->timestamp('stock_deducted_at')->nullable();
            $table->timestamps();
            $table->index(['pickup_date', 'status']);
        });

        Schema::create('order_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->restrictOnDelete();
            $table->enum('item_type', ['ready_made', 'diy', 'flower_stem']);
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('item_name');
            $table->unsignedInteger('quantity');
            $table->decimal('unit_price', 12, 2);
            $table->decimal('subtotal', 12, 2);
            $table->timestamps();
        });

        Schema::create('order_item_components', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_item_id')->constrained()->restrictOnDelete();
            $table->foreignId('flower_id')->constrained()->restrictOnDelete();
            $table->string('flower_name');
            $table->unsignedInteger('stems_per_unit');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_item_components');
        Schema::dropIfExists('order_items');
        Schema::dropIfExists('orders');
    }
};
