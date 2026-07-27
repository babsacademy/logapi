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
        Schema::table('equipements', function (Blueprint $table) {
            $table->string('current_holder')->nullable()->after('localisation')->index();
            $table->string('current_project')->nullable()->after('current_holder');
            $table->timestamp('borrowed_at')->nullable()->after('current_project');
            $table->timestamp('expected_return_at')->nullable()->after('borrowed_at')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('equipements', function (Blueprint $table) {
            $table->dropColumn([
                'current_holder',
                'current_project',
                'borrowed_at',
                'expected_return_at',
            ]);
        });
    }
};
