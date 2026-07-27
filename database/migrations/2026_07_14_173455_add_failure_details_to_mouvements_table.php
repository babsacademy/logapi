<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('mouvements', function (Blueprint $table) {
            $table->string('issue_type')->nullable()->after('action');
            $table->string('urgency')->nullable()->after('issue_type');
            $table->string('photo_path')->nullable()->after('note');
            $table->index(['action', 'urgency']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('mouvements', function (Blueprint $table) {
            $table->dropIndex(['action', 'urgency']);
            $table->dropColumn(['issue_type', 'urgency', 'photo_path']);
        });
    }
};
