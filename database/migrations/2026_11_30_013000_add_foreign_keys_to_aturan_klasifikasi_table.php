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
        Schema::table('aturan_klasifikasi', function (Blueprint $table) {
            $table->foreign(['sektor_id'], 'fk_aturan_sektor')->references(['id'])->on('sektor')->onUpdate('cascade')->onDelete('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('aturan_klasifikasi', function (Blueprint $table) {
            $table->dropForeign('fk_aturan_sektor');
        });
    }
};
