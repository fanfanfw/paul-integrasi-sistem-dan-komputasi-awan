<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reservations', function (Blueprint $table) {
            $table->id();
            $table->string('sku', 64);
            $table->unsignedInteger('qty');
            $table->string('reseller_name', 120);
            $table->string('status', 12);
            $table->dateTime('expires_at');
            $table->index(['status', 'expires_at']);
            $table->timestamps();
        });

        Schema::create('processed_events', function (Blueprint $table) {
            $table->uuid('event_id')->primary();
        });

        Schema::create('inventory_notifications', function (Blueprint $table) {
            $table->uuid('event_id')->primary();
            $table->string('topic');
            $table->json('payload');
            $table->timestamp('created_at');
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
        Schema::dropIfExists('inventory_notifications');
        Schema::dropIfExists('processed_events');
        Schema::dropIfExists('reservations');
    }
};
