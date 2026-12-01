<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('diy_additional_pricing_tiers', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('maximum_stem_count')->unique();
            $table->decimal('additional_fee', 12, 2);
            $table->timestamps();
        });

        Schema::table('order_items', function (Blueprint $table) {
            $table->decimal('diy_additional_fee', 12, 2)->default(0)->after('subtotal');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropColumn('diy_additional_fee');
        });

        Schema::dropIfExists('diy_additional_pricing_tiers');
    }
};
