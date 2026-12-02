<?php

namespace App\Http\Controllers;

use App\Services\PemetaanOtomatisService;
use Illuminate\Http\RedirectResponse;

class PemetaanOtomatisController extends Controller
{
    public function jalankan(
        int $id,
        PemetaanOtomatisService $service
    ): RedirectResponse {
        try {
            $hasil = $service->prosesDataset($id);

            return redirect()
                ->route('pemetaan-kewenangan.show', $id)
                ->with(
                    'success',
                    'Pemetaan otomatis selesai. '
                    . 'Kewenangan: ' . $hasil['kewenangan']
                    . ', OPD pengguna: ' . $hasil['opd_pengguna']
                    . ', relasi dataset: ' . $hasil['relasi_dataset']
                );
        } catch (\Throwable $e) {
            report($e);

            // Saat APP_DEBUG=true (lokal) tampilkan penyebab aslinya.
            $pesan = config('app.debug')
                ? 'Pemetaan otomatis gagal: ' . $e->getMessage()
                    . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')'
                : 'Pemetaan otomatis gagal. Periksa log Laravel.';

            return redirect()
                ->route('pemetaan-kewenangan.show', $id)
                ->with('error', $pesan);
        }
    }
}