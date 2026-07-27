<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sync_operation_receipts', function (Blueprint $table) {
            $table->id();
            $table->uuid('client_uuid');
            $table->string('idempotency_key');
            $table->string('operation');
            $table->json('response')->nullable();
            $table->timestamps();

            $table->unique(['client_uuid', 'idempotency_key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sync_operation_receipts');
    }
};
