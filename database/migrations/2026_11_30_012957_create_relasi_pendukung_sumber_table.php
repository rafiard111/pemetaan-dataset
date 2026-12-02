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
        Schema::create('relasi_pendukung_sumber', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->string('kode_opd_pemilik_sumber')->nullable()->index('idx_relasi_pemilik');
            $table->string('nama_opd_pemilik');
            $table->text('nama_data_sumber')->nullable();
            $table->text('instansi_pendukung_raw');
            $table->string('kode_opd_terkait_sumber')->nullable()->index('idx_relasi_terkait');
            $table->string('nama_opd_terkait');
            $table->string('dasar_relasi')->nullable();
            $table->string('status_bukti')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('relasi_pendukung_sumber');
    }
};
