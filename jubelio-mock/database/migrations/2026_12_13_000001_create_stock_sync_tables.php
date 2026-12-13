<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('marketplace_stock', function (Blueprint $table) {
            $table->string('sku', 64)->primary();
            $table->bigInteger('available');
            $table->timestamp('updated_at');
        });

        Schema::create('sync_logs', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 64);
            $table->bigInteger('available');
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_logs');
        Schema::dropIfExists('marketplace_stock');
    }
};
