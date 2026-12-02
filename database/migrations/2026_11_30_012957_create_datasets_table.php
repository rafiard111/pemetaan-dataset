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
        Schema::create('datasets', function (Blueprint $table) {
            $table->bigIncrements('id');
            $table->unsignedBigInteger('opd_id')->nullable()->index('fk_dataset_opd');
            $table->text('nama_statistik')->nullable();
            $table->text('nama_data_sektoral')->nullable();
            $table->text('urusan')->nullable();
            $table->text('bidang')->nullable();
            $table->text('program')->nullable();
            $table->text('kegiatan')->nullable();
            $table->text('sub_kegiatan')->nullable();
            $table->text('proses_bisnis')->nullable();
            $table->text('deskripsi_data')->nullable();
            $table->text('tujuan_pengumpulan_data')->nullable();
            $table->string('kategori_data')->nullable();
            $table->string('jenis_data')->nullable();
            $table->text('nama_atribut_data')->nullable();
            $table->string('format_data_saat_ini')->nullable();
            $table->string('frekuensi_update')->nullable();
            $table->string('aplikasi_yang_digunakan')->nullable();
            $table->string('status_aplikasi')->nullable();
            $table->string('ketersediaan_api_integrasi')->nullable();
            $table->text('integrasi_dengan')->nullable();
            $table->text('potensi_integrasi')->nullable();
            $table->text('kendala_pengelolaan_data')->nullable();
            $table->text('kebutuhan_opd')->nullable();
            $table->text('digunakan_untuk')->nullable();
            $table->string('data_sudah_tersedia')->nullable();
            $table->text('catatan')->nullable();
            $table->unsignedBigInteger('sektor_id')->nullable()->index('fk_dataset_sektor');
            $table->enum('status_klasifikasi', ['belum', 'terklasifikasi'])->nullable()->default('belum');
            $table->enum('status_pemetaan', ['belum', 'terpetakan'])->nullable()->default('belum');
            $table->decimal('skor_klasifikasi', 10)->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('datasets');
    }
};
