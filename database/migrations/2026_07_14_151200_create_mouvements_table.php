<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('mouvements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->foreignId('equipement_id')->constrained('equipements')->restrictOnDelete();
            $table->string('agent');
            $table->string('projet')->nullable();
            $table->string('chef_production')->nullable();
            $table->string('chef_production_phone')->nullable();
            $table->string('action')->index();
            $table->text('note')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('occurred_at')->index();
            $table->timestamps();

            $table->index(['equipement_id', 'occurred_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('mouvements');
    }
};
