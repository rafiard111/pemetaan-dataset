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
        Schema::create('opd_sumber_excel', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('kode_opd_sumber', 20)->unique('uq_opd_sumber_kode');
            $table->string('nama_opd_sumber');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opd_sumber_excel');
    }
};
