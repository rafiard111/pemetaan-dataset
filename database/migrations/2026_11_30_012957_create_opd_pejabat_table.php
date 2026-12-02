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
        Schema::create('opd_pejabat', function (Blueprint $table) {
            $table->integer('id', true);
            $table->unsignedBigInteger('opd_id');
            $table->enum('peran', ['penandatangan', 'walidata_pendukung', 'pengelola_teknis']);
            $table->string('nama')->nullable();
            $table->string('jabatan')->nullable();
            $table->string('nip', 30)->nullable();
            $table->string('kontak', 100)->nullable();
            $table->timestamps();

            $table->unique(['opd_id', 'peran'], 'uniq_opd_peran');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('opd_pejabat');
    }
};
