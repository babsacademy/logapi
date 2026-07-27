<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipements', function (Blueprint $table) {
            $table->id();
            $table->uuid('uuid')->unique();
            $table->string('nom');
            $table->string('categorie')->index();
            $table->string('serial')->unique();
            $table->string('statut')->default('disponible')->index();
            $table->string('localisation')->index();
            $table->decimal('valeur', 12, 2)->default(0);
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['categorie', 'statut']);
            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipements');
    }
};
