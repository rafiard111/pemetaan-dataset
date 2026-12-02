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
        Schema::table('datasets', function (Blueprint $table) {
            $table->foreign(['opd_id'], 'fk_dataset_opd')->references(['id'])->on('opd')->onUpdate('cascade')->onDelete('set null');
            $table->foreign(['sektor_id'], 'fk_dataset_sektor')->references(['id'])->on('sektor')->onUpdate('cascade')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('datasets', function (Blueprint $table) {
            $table->dropForeign('fk_dataset_opd');
            $table->dropForeign('fk_dataset_sektor');
        });
    }
};
