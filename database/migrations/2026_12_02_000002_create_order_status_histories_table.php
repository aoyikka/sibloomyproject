<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_status_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('status', 40);
            $table->timestamp('reached_at')->nullable();
            $table->unique(['order_id', 'status']);
        });

        DB::table('orders')
            ->select(['id', 'status', 'created_at'])
            ->orderBy('id')
            ->chunkById(500, function ($orders): void {
                $history = [];

                foreach ($orders as $order) {
                    $history[] = [
                        'order_id' => $order->id,
                        'status' => 'pending_confirmation',
                        'reached_at' => $order->created_at,
                    ];

                    if ($order->status !== 'pending_confirmation') {
                        $history[] = [
                            'order_id' => $order->id,
                            'status' => $order->status,
                            'reached_at' => null,
                        ];
                    }
                }

                DB::table('order_status_histories')->insert($history);
            });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_status_histories');
    }
};
