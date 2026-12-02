<?php

namespace App\Http\Controllers;

use App\Services\PemetaanOtomatisService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * Pemetaan kewenangan dataset:
 * - siapa pemilik / produsen data (OPD)
 * - siapa penandatangan, walidata pendukung, pengelola teknis (tabel opd_pejabat)
 * - urusan yang dipegang OPD & usulan OPD berwenang per topik (tabel kew_*)
 * - OPD pendukung/terkait (tabel relasi_pendukung_sumber)
 * - dataset bernama sama di OPD lain
 *
 * Setiap sumber dicek dulu keberadaan tabelnya, sehingga halaman
 * tetap tampil walaupun salah satu tabel belum dibuat.
 */
class PemetaanKewenanganController extends Controller
{
    private const BELUM_TERIDENTIFIKASI = 'Belum teridentifikasi';

    /**
     * Daftar dataset + pencarian.
     */
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));

        $datasets = DB::table('datasets as d')
            ->leftJoin('opd as o', 'o.id', '=', 'd.opd_id')
            ->select([
                'd.id',
                'd.nama_statistik',
                'd.nama_data_sektoral',
                'd.urusan',
                'd.bidang',
                'o.nama_opd',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $like = '%' . $search . '%';

                $query->where(function ($q) use ($like) {
                    $q->where('d.nama_data_sektoral', 'like', $like)
                        ->orWhere('d.nama_statistik', 'like', $like)
                        ->orWhere('o.nama_opd', 'like', $like)
                        ->orWhere('o.singkatan', 'like', $like);
                });
            })
            ->orderBy('o.nama_opd')
            ->orderBy('d.id')
            ->paginate(20)
            ->withQueryString();

        return view('pemetaan-kewenangan.index', compact('datasets'));
    }

    /**
     * Detail kewenangan satu dataset.
     */
    public function show(int $id, PemetaanOtomatisService $service)
    {
        $dataset = DB::table('datasets as d')
            ->leftJoin('opd as o', 'o.id', '=', 'd.opd_id')
            ->leftJoin('sektor as s', 's.id', '=', 'd.sektor_id')
            ->select([
                'd.*',
                'o.nama_opd',
                'o.kode_opd',
                'o.singkatan',
                's.nama_sektor',
            ])
            ->where('d.id', $id)
            ->first();

        abort_if(!$dataset, 404, 'Dataset tidak ditemukan.');

        $namaDataset = trim((string) (
            $dataset->nama_data_sektoral
            ?: $dataset->nama_statistik
            ?: 'Dataset tanpa nama'
        ));

        $namaNormal = Str::lower($namaDataset);

        return view('pemetaan-kewenangan.show', [
            'dataset' => $dataset,
            'namaDataset' => $namaDataset,
            'pejabat' => $this->ambilPejabat($dataset, $service),
            'pejabatKhusus' => Schema::hasTable('dataset_pejabat')
                ? DB::table('dataset_pejabat')->where('dataset_id', $dataset->id)->get()->keyBy('peran')
                : null,
            'kewenangan' => $this->ambilKewenangan($dataset, $namaDataset),
            'opdTerkait' => $this->ambilOpdTerkait($dataset->nama_opd, $namaNormal),
            'datasetSama' => $this->ambilDatasetSama($dataset, $namaNormal),
            'dipakaiOleh' => $this->ambilOpdPengguna($dataset->nama_opd),
            'hasilOtomatis' => $this->ambilHasilOtomatis($dataset->id),
        ]);
    }

    /**
     * Simpan pejabat khusus untuk satu dataset.
     * Peran yang dikosongkan semua kolomnya dihapus -> kembali ke default.
     */
    public function simpanPejabat(Request $request, int $id)
    {
        abort_unless(DB::table('datasets')->where('id', $id)->exists(), 404);

        if (!Schema::hasTable('dataset_pejabat')) {
            return back()->with('error', 'Tabel dataset_pejabat belum dibuat. Jalankan dataset_pejabat.sql.');
        }

        $request->validate([
            'pejabat' => ['array'],
            'pejabat.*.nama' => ['nullable', 'string', 'max:255'],
            'pejabat.*.jabatan' => ['nullable', 'string', 'max:255'],
            'pejabat.*.nip' => ['nullable', 'string', 'max:30'],
            'pejabat.*.kontak' => ['nullable', 'string', 'max:100'],
        ]);

        $input = $request->input('pejabat', []);
        $now = now();

        DB::transaction(function () use ($input, $id, $now) {
            foreach (PemetaanOtomatisService::PERAN_PEJABAT as $peran) {
                $data = array_map(
                    fn ($v) => ($v = trim((string) $v)) === '' ? null : $v,
                    array_intersect_key($input[$peran] ?? [], array_flip(['nama', 'jabatan', 'nip', 'kontak']))
                ) + ['nama' => null, 'jabatan' => null, 'nip' => null, 'kontak' => null];

                $kunci = ['dataset_id' => $id, 'peran' => $peran];

                if (!array_filter($data)) {
                    DB::table('dataset_pejabat')->where($kunci)->delete();
                    continue;
                }

                $ada = DB::table('dataset_pejabat')->where($kunci)->exists();

                DB::table('dataset_pejabat')->updateOrInsert(
                    $kunci,
                    $data + ['updated_at' => $now] + ($ada ? [] : ['created_at' => $now])
                );
            }
        });

        return redirect()
            ->route('pemetaan-kewenangan.show', $id)
            ->with('success', 'Pejabat dataset disimpan.');
    }

    /**
     * Hasil tersimpan dari tombol "Jalankan Pemetaan Otomatis" (tabel dataset_pemetaan).
     */
    private function ambilHasilOtomatis(int $datasetId): array
    {
        if (!Schema::hasTable('dataset_pemetaan')) {
            return ['tersedia' => false, 'baris' => collect(), 'waktu' => null];
        }

        $baris = DB::table('dataset_pemetaan')
            ->where('dataset_id', $datasetId)
            ->orderByRaw("FIELD(jenis, 'kewenangan', 'opd_pengguna', 'relasi_dataset')")
            ->orderBy('id')
            ->get();

        return [
            'tersedia' => true,
            'baris' => $baris->groupBy('jenis'),
            'waktu' => $baris->max('updated_at'),
        ];
    }

    /**
     * Penandatangan, walidata pendukung, pengelola teknis (tabel opd_pejabat),
     * ditambah peran tetap tingkat kota.
     */
    private function ambilPejabat(object $dataset, PemetaanOtomatisService $service): array
    {
        return [
            // Per dataset, dengan cadangan bidang / default OPD (lihat service).
            'opd' => $service->pejabatDataset($dataset),

            // Peran tetap tingkat kota (kerangka Satu Data Indonesia).
            'walidata_kota' => 'Dinas Komunikasi, Informatika, Statistik, dan Persandian',
            'pembina_data' => 'Badan Pusat Statistik (BPS) Kota Surakarta',
        ];
    }

    /**
     * Urusan yang dipegang OPD dan usulan OPD berwenang untuk topik dataset.
     * Sumber: tabel add-on kew_* (snapshot 35 file OPD).
     */
    private function ambilKewenangan(object $dataset, string $namaDataset): array
    {
        $hasil = [
            'tersedia' => false,
            'kew_opd' => null,
            'urusan_opd' => collect(),
            'topik' => null,
            'opd_berwenang' => null,
            'dominasi' => collect(),
        ];

        if (!Schema::hasTable('kew_opd') || !Schema::hasTable('kew_urusan')) {
            return $hasil;
        }

        $hasil['tersedia'] = true;

        // 1. Cocokkan OPD aplikasi ke kew_opd (nama pendek, mis. "Disdik").
        $kewOpd = $this->cocokkanKewOpd($dataset);
        $hasil['kew_opd'] = $kewOpd;

        if ($kewOpd) {
            $hasil['urusan_opd'] = DB::table('kew_kewenangan_urusan as ku')
                ->join('kew_urusan as u', 'u.id', '=', 'ku.urusan_id')
                ->where('ku.opd_id', $kewOpd->id)
                ->orderBy('u.nama')
                ->pluck('u.nama');
        }

        // 2. Deteksi topik dari teks dataset memakai pola regex kew_domain_topik.
        $teks = Str::lower(implode(' ', array_filter([
            $namaDataset,
            $dataset->nama_statistik ?? null,
            $dataset->urusan ?? null,
        ])));

        try {
            $topik = DB::table('kew_domain_topik')
                ->whereNotNull('pola_regex')
                ->whereRaw('? REGEXP pola_regex', [$teks])
                ->orderBy('id')
                ->first();
        } catch (\Throwable $e) {
            // Versi database tidak mendukung pola regex tertentu.
            $topik = null;
        }

        $hasil['topik'] = $topik;

        // 3. Usulan OPD berwenang + sebaran OPD untuk topik tersebut.
        if ($topik && Schema::hasTable('kew_data_sektoral')) {
            try {
                $hasil['opd_berwenang'] = DB::table('kew_v_topik_opd_utama')
                    ->where('domain_topik', $topik->nama)
                    ->first();

                $hasil['dominasi'] = DB::table('kew_v_dominasi_topik')
                    ->where('domain_topik_id', $topik->id)
                    ->orderBy('peringkat')
                    ->limit(5)
                    ->get();
            } catch (\Throwable $e) {
                // View belum ada / window function tidak didukung.
            }
        }

        return $hasil;
    }

    /**
     * kew_opd memakai nama pendek ("Disdik", "Kec. Jebres", "Setwan (...)").
     * Dicocokkan dengan singkatan atau nama OPD aplikasi.
     */
    private function cocokkanKewOpd(object $dataset): ?object
    {
        $kandidat = array_filter([
            $this->normal($dataset->singkatan ?? ''),
            $this->normal($dataset->nama_opd ?? ''),
            // "Kecamatan Jebres" -> "kecjebres" agar cocok dengan "Kec. Jebres"
            $this->normal(str_ireplace('Kecamatan', 'Kec', (string) ($dataset->nama_opd ?? ''))),
        ]);

        if (empty($kandidat)) {
            return null;
        }

        foreach (DB::table('kew_opd')->get() as $kew) {
            $namaKew = $this->normal($kew->nama);

            foreach ($kandidat as $k) {
                // Sama persis, atau kew_opd diawali kandidat
                // (mis. "setwansekretariatdprd" diawali "setwan").
                if ($namaKew === $k || Str::startsWith($namaKew, $k)) {
                    return $kew;
                }
            }
        }

        return null;
    }

    /**
     * OPD pendukung/terkait yang tercatat untuk dataset ini.
     */
    private function ambilOpdTerkait(?string $namaOpd, string $namaNormal)
    {
        if (!$namaOpd || !Schema::hasTable('relasi_pendukung_sumber')) {
            return collect();
        }

        return DB::table('relasi_pendukung_sumber')
            ->selectRaw("
                nama_opd_terkait,
                MIN(kode_opd_terkait_sumber) AS kode_opd_terkait,
                GROUP_CONCAT(DISTINCT dasar_relasi SEPARATOR ' | ') AS dasar_relasi,
                GROUP_CONCAT(DISTINCT instansi_pendukung_raw SEPARATOR ' | ') AS teks_sumber
            ")
            ->where('nama_opd_pemilik', $namaOpd)
            ->whereRaw('LOWER(TRIM(nama_data_sumber)) = ?', [$namaNormal])
            ->whereNotNull('nama_opd_terkait')
            ->where('nama_opd_terkait', '<>', self::BELUM_TERIDENTIFIKASI)
            ->groupBy('nama_opd_terkait')
            ->orderBy('nama_opd_terkait')
            ->get();
    }

    /**
     * Dataset dengan nama sama di OPD lain (kandidat duplikat / hubungan antar-dataset).
     */
    private function ambilDatasetSama(object $dataset, string $namaNormal)
    {
        return DB::table('datasets as d')
            ->leftJoin('opd as o', 'o.id', '=', 'd.opd_id')
            ->select(['d.id', 'd.nama_data_sektoral', 'd.nama_statistik', 'o.nama_opd'])
            ->where('d.id', '<>', $dataset->id)
            ->where(function ($q) use ($namaNormal) {
                $q->whereRaw('LOWER(TRIM(d.nama_data_sektoral)) = ?', [$namaNormal])
                    ->orWhereRaw('LOWER(TRIM(d.nama_statistik)) = ?', [$namaNormal]);
            })
            ->orderBy('o.nama_opd')
            ->limit(20)
            ->get();
    }

    /**
     * OPD lain yang mencantumkan OPD ini sebagai pendukung
     * (artinya data OPD ini dipakai oleh OPD tersebut).
     */
    private function ambilOpdPengguna(?string $namaOpd)
    {
        if (!$namaOpd || !Schema::hasTable('relasi_pendukung_sumber')) {
            return collect();
        }

        return DB::table('relasi_pendukung_sumber')
            ->selectRaw('nama_opd_pemilik, COUNT(DISTINCT LOWER(TRIM(nama_data_sumber))) AS jumlah_dataset')
            ->where('nama_opd_terkait', $namaOpd)
            ->where('nama_opd_pemilik', '<>', $namaOpd)
            ->groupBy('nama_opd_pemilik')
            ->orderByDesc('jumlah_dataset')
            ->limit(15)
            ->get();
    }

    private function normal(?string $teks): string
    {
        return (string) preg_replace('/[^a-z0-9]+/', '', Str::lower((string) $teks));
    }
}