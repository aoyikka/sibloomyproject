<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('occasions', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->string('slug')->unique();
            $table->text('description')->nullable();
            $table->string('image')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('occasion_product', function (Blueprint $table) {
            $table->id();
            $table->foreignId('occasion_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->timestamps();
            $table->unique(['occasion_id', 'product_id']);
            $table->index(['product_id', 'occasion_id']);
        });

        Schema::table('products', function (Blueprint $table) {
            $table->string('primary_color')->nullable()->index();
            $table->json('secondary_colors')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['primary_color']);
            $table->dropColumn(['primary_color', 'secondary_colors']);
        });

        Schema::dropIfExists('occasion_product');
        Schema::dropIfExists('occasions');
    }
};
