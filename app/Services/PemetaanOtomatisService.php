<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Memetakan satu dataset secara otomatis lalu menyimpan hasilnya
 * ke tabel dataset_pemetaan (hasil lama dataset itu diganti).
 *
 *  - kewenangan     : produsen data, penandatangan, walidata pendukung,
 *                     pengelola teknis, walidata kota, pembina data,
 *                     dan usulan OPD berwenang dari data kew_*.
 *  - opd_pengguna   : OPD pendukung/terkait dari relasi_pendukung_sumber.
 *  - relasi_dataset : dataset bernama sama (di OPD lain atau OPD yang sama).
 */
class PemetaanOtomatisService
{
    private const BELUM_TERIDENTIFIKASI = 'Belum teridentifikasi';

    public const PERAN_PEJABAT = ['penandatangan', 'walidata_pendukung', 'pengelola_teknis'];

    public const LABEL_SUMBER = [
        'dataset' => 'khusus dataset',
        'bidang' => 'dari bidang dataset',
        'opd' => 'default OPD',
    ];

    private ?Collection $cacheOpd = null;

    /**
     * Pejabat untuk SATU dataset. Urutan prioritas per peran:
     *   1. dataset_pejabat (diisi khusus untuk dataset ini)
     *   2. pengelola_teknis saja: "Kepala <bidang>" dari datasets.bidang
     *   3. opd_pejabat (default OPD)
     * Setiap hasil diberi properti ->sumber: dataset | bidang | opd.
     *
     * $dataset minimal punya: id, opd_id, bidang.
     */
    public function pejabatDataset(object $dataset): array
    {
        $khusus = Schema::hasTable('dataset_pejabat')
            ? DB::table('dataset_pejabat')->where('dataset_id', $dataset->id)->get()->keyBy('peran')
            : collect();

        $perOpd = ($dataset->opd_id && Schema::hasTable('opd_pejabat'))
            ? DB::table('opd_pejabat')->where('opd_id', $dataset->opd_id)->get()->keyBy('peran')
            : collect();

        $hasil = [];

        foreach (self::PERAN_PEJABAT as $peran) {
            $k = $khusus->get($peran);
            $o = $perOpd->get($peran);

            if ($k && ($k->nama || $k->jabatan)) {
                $hasil[$peran] = $this->pejabat($k->nama, $k->jabatan, $k->nip, $k->kontak, 'dataset');
            } elseif ($peran === 'pengelola_teknis' && ($jabatan = $this->jabatanDariBidang($dataset->bidang ?? null))) {
                $hasil[$peran] = $this->pejabat(null, $jabatan, null, null, 'bidang');
            } elseif ($o && ($o->nama || $o->jabatan)) {
                $hasil[$peran] = $this->pejabat($o->nama, $o->jabatan, $o->nip, $o->kontak, 'opd');
            } else {
                $hasil[$peran] = null;
            }
        }

        return $hasil;
    }

    /** "Bidang Pelayanan Kesehatan" -> "Kepala Bidang Pelayanan Kesehatan"; "Kesmas" -> "Kepala Bidang Kesmas". */
    private function jabatanDariBidang(?string $bidang): ?string
    {
        $bidang = trim((string) $bidang);

        if ($bidang === '' || $bidang === '-') {
            return null;
        }

        if (preg_match('/^(bidang|bagian|seksi|sub ?bagian|subbag|upt|uptd|kelurahan|sekretariat)\b/i', $bidang)) {
            return 'Kepala ' . $bidang;
        }

        return 'Kepala Bidang ' . $bidang;
    }

    private function pejabat(?string $nama, ?string $jabatan, ?string $nip, ?string $kontak, string $sumber): object
    {
        return (object) compact('nama', 'jabatan', 'nip', 'kontak', 'sumber');
    }

    public function prosesDataset(int $id): array
    {
        if (!Schema::hasTable('dataset_pemetaan')) {
            throw new RuntimeException(
                'Tabel dataset_pemetaan belum dibuat. Jalankan dataset_pemetaan.sql di phpMyAdmin.'
            );
        }

        $dataset = DB::table('datasets as d')
            ->leftJoin('opd as o', 'o.id', '=', 'd.opd_id')
            ->select(['d.*', 'o.nama_opd', 'o.singkatan'])
            ->where('d.id', $id)
            ->first();

        if (!$dataset) {
            throw new RuntimeException("Dataset dengan id {$id} tidak ditemukan.");
        }

        $namaDataset = trim((string) ($dataset->nama_data_sektoral ?: $dataset->nama_statistik));
        $namaNormal = Str::lower($namaDataset);

        $kewenangan = $this->petakanKewenangan($dataset, $namaDataset);
        $pengguna = $namaNormal !== '' ? $this->petakanOpdPengguna($dataset, $namaNormal) : [];
        $relasi = $namaNormal !== '' ? $this->petakanRelasiDataset($dataset, $namaNormal) : [];

        $now = now();
        $semua = array_map(
            fn (array $baris) => $baris + ['dataset_id' => $id, 'created_at' => $now, 'updated_at' => $now],
            array_merge($kewenangan, $pengguna, $relasi)
        );

        DB::transaction(function () use ($id, $semua) {
            DB::table('dataset_pemetaan')->where('dataset_id', $id)->delete();

            foreach (array_chunk($semua, 200) as $chunk) {
                DB::table('dataset_pemetaan')->insert($chunk);
            }
        });

        return [
            'kewenangan' => count($kewenangan),
            'opd_pengguna' => count($pengguna),
            'relasi_dataset' => count($relasi),
        ];
    }

    // =====================================================================
    // KEWENANGAN
    // =====================================================================

    private function petakanKewenangan(object $dataset, string $namaDataset): array
    {
        $hasil = [];

        // 1. Produsen data = OPD pemilik dataset.
        if ($dataset->opd_id) {
            $hasil[] = $this->baris('kewenangan', [
                'peran' => 'produsen_data',
                'opd_id' => $dataset->opd_id,
                'nama_opd' => $dataset->nama_opd,
                'keterangan' => 'OPD pemilik/pengunggah dataset',
            ]);
        }

        // 2. Pejabat per dataset (dengan cadangan bidang / OPD).
        foreach ($this->pejabatDataset($dataset) as $peran => $p) {
            if (!$p) {
                continue;
            }

            $hasil[] = $this->baris('kewenangan', [
                'peran' => $peran,
                'opd_id' => $dataset->opd_id,
                'nama_opd' => $dataset->nama_opd,
                'keterangan' => implode(' - ', array_filter([
                    $p->nama,
                    $p->jabatan,
                    $p->nip ? 'NIP ' . $p->nip : null,
                ])) . ' [' . self::LABEL_SUMBER[$p->sumber] . ']',
            ]);
        }

        // 3. Peran tetap tingkat kota.
        $walidata = $this->cariOpdDenganPola('Dinas Komunikasi%');
        $hasil[] = $this->baris('kewenangan', [
            'peran' => 'walidata',
            'opd_id' => $walidata->id ?? null,
            'nama_opd' => $walidata->nama_opd ?? 'Dinas Komunikasi, Informatika, Statistik, dan Persandian',
            'keterangan' => 'Walidata tingkat kota (Satu Data Indonesia)',
        ]);

        $pembina = $this->cariOpdDenganPola('Badan Pusat Statistik%');
        $hasil[] = $this->baris('kewenangan', [
            'peran' => 'pembina_data',
            'opd_id' => $pembina->id ?? null,
            'nama_opd' => $pembina->nama_opd ?? 'Badan Pusat Statistik Kota Surakarta',
            'keterangan' => 'Pembina data statistik sektoral',
        ]);

        // 4. Usulan OPD berwenang berdasarkan topik (kew_*).
        $usulan = $this->usulanOpdBerwenang($dataset, $namaDataset);
        if ($usulan) {
            $hasil[] = $usulan;
        }

        return $hasil;
    }

    private function usulanOpdBerwenang(object $dataset, string $namaDataset): ?array
    {
        if (!Schema::hasTable('kew_domain_topik')) {
            return null;
        }

        $teks = Str::lower(implode(' ', array_filter([
            $namaDataset,
            $dataset->nama_statistik ?? null,
            $dataset->urusan ?? null,
        ])));

        if ($teks === '') {
            return null;
        }

        try {
            $topik = DB::table('kew_domain_topik')
                ->whereNotNull('pola_regex')
                ->whereRaw('? REGEXP pola_regex', [$teks])
                ->orderBy('id')
                ->first();

            if (!$topik) {
                return null;
            }

            $utama = DB::table('kew_v_topik_opd_utama')
                ->where('domain_topik', $topik->nama)
                ->first();
        } catch (\Throwable $e) {
            // View/regex tidak didukung -> lewati tanpa menggagalkan proses.
            return null;
        }

        if (!$utama || !$utama->opd_utama) {
            return null;
        }

        $opd = $this->cariOpdDariNamaKew($utama->opd_utama);

        return $this->baris('kewenangan', [
            'peran' => 'opd_berwenang_usulan',
            'opd_id' => $opd->id ?? null,
            'nama_opd' => $opd->nama_opd ?? $utama->opd_utama,
            'skor' => $utama->dominasi_persen,
            'keterangan' => "Topik {$topik->nama}; {$utama->jumlah_data} dari {$utama->total_domain} data; status {$utama->status}",
        ]);
    }

    // =====================================================================
    // OPD PENGGUNA / PENDUKUNG
    // =====================================================================

    private function petakanOpdPengguna(object $dataset, string $namaNormal): array
    {
        if (!$dataset->nama_opd || !Schema::hasTable('relasi_pendukung_sumber')) {
            return [];
        }

        $baris = DB::table('relasi_pendukung_sumber')
            ->selectRaw("
                nama_opd_terkait,
                GROUP_CONCAT(DISTINCT dasar_relasi SEPARATOR ' | ') AS dasar_relasi
            ")
            ->where('nama_opd_pemilik', $dataset->nama_opd)
            ->whereRaw('LOWER(TRIM(nama_data_sumber)) = ?', [$namaNormal])
            ->whereNotNull('nama_opd_terkait')
            ->where('nama_opd_terkait', '<>', '')
            ->where('nama_opd_terkait', '<>', self::BELUM_TERIDENTIFIKASI)
            ->where('nama_opd_terkait', '<>', $dataset->nama_opd)
            ->groupBy('nama_opd_terkait')
            ->get();

        $opdPerNama = $this->daftarOpd()->keyBy('nama_opd');

        return $baris->map(fn ($r) => $this->baris('opd_pengguna', [
            'peran' => 'pendukung',
            'opd_id' => $opdPerNama->get($r->nama_opd_terkait)->id ?? null,
            'nama_opd' => $r->nama_opd_terkait,
            'keterangan' => $r->dasar_relasi,
        ]))->all();
    }

    // =====================================================================
    // RELASI DATASET
    // =====================================================================

    private function petakanRelasiDataset(object $dataset, string $namaNormal): array
    {
        $baris = DB::table('datasets as d')
            ->leftJoin('opd as o', 'o.id', '=', 'd.opd_id')
            ->select(['d.id', 'd.opd_id', 'o.nama_opd'])
            ->where('d.id', '<>', $dataset->id)
            ->where(function ($q) use ($namaNormal) {
                $q->whereRaw('LOWER(TRIM(d.nama_data_sektoral)) = ?', [$namaNormal])
                    ->orWhereRaw('LOWER(TRIM(d.nama_statistik)) = ?', [$namaNormal]);
            })
            ->limit(100)
            ->get();

        return $baris->map(function ($r) use ($dataset) {
            $opdSama = (int) $r->opd_id === (int) $dataset->opd_id;

            return $this->baris('relasi_dataset', [
                'peran' => $opdSama ? 'duplikat_internal' : 'nama_sama_opd_lain',
                'opd_id' => $r->opd_id,
                'nama_opd' => $r->nama_opd,
                'dataset_terkait_id' => $r->id,
                'keterangan' => $opdSama
                    ? 'Nama sama di OPD yang sama (kemungkinan diunggah ganda)'
                    : 'Nama sama di OPD lain (kandidat duplikasi/integrasi)',
            ]);
        })->all();
    }

    // =====================================================================
    // HELPER
    // =====================================================================

    /** Semua baris punya kolom yang sama agar bisa di-insert massal. */
    private function baris(string $jenis, array $data): array
    {
        return array_merge([
            'jenis' => $jenis,
            'peran' => null,
            'opd_id' => null,
            'nama_opd' => null,
            'dataset_terkait_id' => null,
            'skor' => null,
            'keterangan' => null,
        ], $data);
    }

    private function daftarOpd(): Collection
    {
        return $this->cacheOpd ??= DB::table('opd')->select(['id', 'nama_opd', 'singkatan'])->get();
    }

    private function cariOpdDenganPola(string $pola): ?object
    {
        return DB::table('opd')->where('nama_opd', 'like', $pola)->orderBy('id')->first();
    }

    /** kew_opd memakai nama pendek ("Disdik", "Kec. Jebres") -> cari OPD aplikasi. */
    private function cariOpdDariNamaKew(string $namaKew): ?object
    {
        $target = $this->normal($namaKew);

        foreach ($this->daftarOpd() as $opd) {
            $kandidat = array_filter([
                $this->normal($opd->singkatan ?? ''),
                $this->normal($opd->nama_opd),
                $this->normal(str_ireplace('Kecamatan', 'Kec', $opd->nama_opd)),
            ], fn ($k) => strlen($k) >= 3);

            foreach ($kandidat as $k) {
                if ($target === $k || Str::startsWith($target, $k)) {
                    return $opd;
                }
            }
        }

        return null;
    }

    private function normal(?string $teks): string
    {
        return (string) preg_replace('/[^a-z0-9]+/', '', Str::lower((string) $teks));
    }
}