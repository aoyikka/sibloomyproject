<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('bouquet_capacity_settings', function (Blueprint $table) {
            $table->string('setting_key')->primary();
            $table->unsignedInteger('default_capacity');
            $table->timestamps();
        });

        Schema::create('daily_bouquet_capacities', function (Blueprint $table) {
            $table->id();
            $table->date('capacity_date')->unique();
            $table->unsignedInteger('capacity');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_bouquet_capacities');
        Schema::dropIfExists('bouquet_capacity_settings');
    }
};
