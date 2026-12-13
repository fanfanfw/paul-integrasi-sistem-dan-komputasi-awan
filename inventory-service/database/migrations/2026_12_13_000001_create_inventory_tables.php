<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->string('sku', 64)->primary();
            $table->string('name');
            $table->string('size', 10);
            $table->unsignedInteger('price');
            $table->unsignedInteger('stock_a');
            $table->unsignedInteger('stock_b');
            $table->unsignedInteger('min_stock_a');
            $table->unsignedInteger('reserved_qty')->default(0);
        });

        Schema::create('transfers', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 64);
            $table->foreign('sku')->references('sku')->on('products');
            $table->char('from', 1);
            $table->char('to', 1);
            $table->unsignedInteger('qty');
            $table->timestamp('created_at');
        });

        Schema::create('processed_events', function (Blueprint $table) {
            $table->uuid('event_id')->primary();
        });

        Schema::create('integration_outbox', function (Blueprint $table) {
            $table->id();
            $table->string('topic');
            $table->json('payload');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('integration_outbox');
        Schema::dropIfExists('processed_events');
        Schema::dropIfExists('transfers');
        Schema::dropIfExists('products');
    }
};
