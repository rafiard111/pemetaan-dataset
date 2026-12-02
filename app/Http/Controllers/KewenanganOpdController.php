<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\DB;

class KewenanganOpdController extends Controller
{
    public function index()
    {
        // Ringkasan data dari tabel add-on kewenangan OPD.
        $ringkasan = [
            'opd' => DB::table('kew_opd')->count(),
            'data_sektoral' => DB::table('kew_data_sektoral')->count(),
            'domain' => DB::table('kew_domain_topik')->count(),
            'relasi' => DB::table('kew_data_pendukung')->count(),
        ];

        // Topik dan OPD utama merupakan hasil perhitungan/usulan dari view SQL.
        $topikUtama = DB::table('kew_v_topik_opd_utama')
            ->orderByDesc('jumlah_data')
            ->limit(15)
            ->get();

        // Relasi OPD produsen -> OPD pendukung; kelompok umum/eksternal tidak ditampilkan.
        $relasiTerkuat = DB::table('kew_v_relasi_edge')
            ->where('tipe_pendukung', 'OPD')
            ->orderByDesc('jumlah_data')
            ->limit(20)
            ->get();

        $ringkasanOpd = DB::table('kew_v_relasi_ringkas')
            ->orderByDesc('kali_menjadi_pendukung')
            ->limit(15)
            ->get();

        return view('kewenangan-opd.index', compact(
            'ringkasan',
            'topikUtama',
            'relasiTerkuat',
            'ringkasanOpd'
        ));
    }
}
