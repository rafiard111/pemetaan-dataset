@extends('layouts.app')

@section('content')
@php
    use Illuminate\Support\Str;
    use App\Services\PemetaanOtomatisService;

    $labelPeran = [
        'penandatangan' => ['Penandatangan', 'Pejabat berwenang menandatangani data'],
        'walidata_pendukung' => ['Walidata Pendukung', 'Pendamping walidata di tingkat OPD'],
        'pengelola_teknis' => ['Pengelola Teknis', 'Mengurus dan memutakhirkan data'],
    ];

    $labelJenis = [
        'kewenangan' => 'Kewenangan',
        'opd_pengguna' => 'OPD Pendukung / Pengguna',
        'relasi_dataset' => 'Relasi Dataset',
    ];

    $ikon = fn (string $d) => '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="' . $d . '"/></svg>';
    $ikonUsers = 'M15 19.128a9.38 9.38 0 0 0 2.625.372 9.337 9.337 0 0 0 4.121-.952 4.125 4.125 0 0 0-7.533-2.493M15 19.128v-.003c0-1.113-.285-2.16-.786-3.07M15 19.128v.106A12.318 12.318 0 0 1 8.624 21c-2.331 0-4.512-.645-6.374-1.766l-.001-.109a6.375 6.375 0 0 1 11.964-3.07M12 6.375a3.375 3.375 0 1 1-6.75 0 3.375 3.375 0 0 1 6.75 0Zm8.25 2.25a2.625 2.625 0 1 1-5.25 0 2.625 2.625 0 0 1 5.25 0Z';
    $ikonLink = 'M13.19 8.688a4.5 4.5 0 0 1 1.242 7.244l-4.5 4.5a4.5 4.5 0 0 1-6.364-6.364l1.757-1.757m13.35-.622 1.757-1.757a4.5 4.5 0 0 0-6.364-6.364l-4.5 4.5a4.5 4.5 0 0 0 1.242 7.244';
    $ikonCopy = 'M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75';
    $ikonTag = 'M9.568 3H5.25A2.25 2.25 0 0 0 3 5.25v4.318c0 .597.237 1.17.659 1.591l9.581 9.581c.699.699 1.78.872 2.607.33a18.095 18.095 0 0 0 5.223-5.223c.542-.827.369-1.908-.33-2.607L11.16 3.66A2.25 2.25 0 0 0 9.568 3ZM6 6h.008v.008H6V6Z';

    $jumlahTerkait = $opdTerkait->count();
    $jumlahPengguna = $dipakaiOleh->count();
    $jumlahSama = $datasetSama->count();

    $terisi = collect($pejabat['opd'])->filter(fn ($p) => $p && $p->nama)->count();
    $persenLengkap = (int) round($terisi / count($labelPeran) * 100);
@endphp

<style>
    .pk {
        --pk-navy: #0c2a4d;
        --pk-navy-2: #16407a;
        --pk-accent: #c8962e;
        --pk-ink: #172033;
        --pk-muted: #667085;
        --pk-line: #e4e8ef;
        --pk-soft: #f5f7fb;
        --pk-ok: #12805c;
        --pk-warn: #b54708;
        color: var(--pk-ink);
        font-feature-settings: "tnum";
    }
    .pk * { box-sizing: border-box; }

    /* ---------- Layout mandiri (tidak bergantung pada Bootstrap) ---------- */
    .pk { max-width: 1240px; margin: 0 auto; padding: 1rem 1.25rem 3rem; }
    .pk .row { display: grid; grid-template-columns: repeat(12, minmax(0, 1fr)); gap: 1rem; }
    .pk .row.g-2 { gap: .6rem; }
    .pk .row.align-items-center { align-items: center; }
    .pk .row > * { grid-column: span 12; min-width: 0; }
    .pk .col-6 { grid-column: span 6; }
    @media (min-width: 768px) {
        .pk .col-md-6 { grid-column: span 6; }
    }
    @media (min-width: 992px) {
        .pk .col-lg-3 { grid-column: span 3; }
        .pk .col-lg-4 { grid-column: span 4; }
        .pk .col-lg-8 { grid-column: span 8; }
        .pk .text-lg-end { text-align: right; }
    }
    .pk .mt-1 { margin-top: .25rem; } .pk .mt-2 { margin-top: .5rem; } .pk .mt-3 { margin-top: 1rem; }
    .pk .mb-2 { margin-bottom: .5rem; } .pk .mb-3 { margin-bottom: 1rem; }
    .pk .my-3 { margin-top: 1rem; margin-bottom: 1rem; }
    .pk .ms-1 { margin-left: .25rem; }
    .pk .px-3 { padding-left: 1rem; padding-right: 1rem; } .pk .py-2 { padding-top: .5rem; padding-bottom: .5rem; }
    .pk .d-flex { display: flex; } .pk .flex-grow-1 { flex-grow: 1; }
    .pk .justify-content-between { justify-content: space-between; }
    .pk .align-items-end { align-items: flex-end; } .pk .align-items-center { align-items: center; }
    .pk .gap-2 { gap: .5rem; } .pk .h-100 { height: 100%; }
    .pk .text-end { text-align: right; } .pk .text-muted { color: var(--pk-muted); }
    .pk .fw-semibold { font-weight: 600; } .pk .text-decoration-none { text-decoration: none; }
    .pk .table-responsive { overflow-x: auto; }
    .pk .form-control { display: block; width: 100%; padding: .5rem .7rem; background: #fff; border: 1px solid #d5dbe5; color: var(--pk-ink); line-height: 1.4; outline: 0; }
    .pk hr { border: 0; border-top: 1px solid var(--pk-line); }
    .pk .alert { padding: .85rem 1.1rem; border-radius: 12px; margin-bottom: 1rem; font-size: .92rem; font-weight: 500; border: 1px solid transparent; }
    .pk .alert-success { background: #e7f6ef; color: #0b5d42; border-color: #bfe5d2; }
    .pk .alert-danger { background: #fdecec; color: #912018; border-color: #f6c3bf; }
    .pk a { color: var(--pk-navy-2); }
    .pk .pk-btn, .pk .pk-btn:hover { text-decoration: none; cursor: pointer; }
    .pk .pk-btn { color: #fff; }
    .pk .pk-btn.ghost { color: var(--pk-navy); }

    /* ---------- Header ---------- */
    .pk-crumb { font-size: .8rem; color: var(--pk-muted); }
    .pk-crumb a { color: var(--pk-muted); text-decoration: none; }
    .pk-crumb a:hover { color: var(--pk-navy-2); }
    .pk-head { background: #fff; border: 1px solid var(--pk-line); border-radius: 16px; overflow: hidden; }
    .pk-head-bar { height: 4px; background: linear-gradient(90deg, var(--pk-navy) 0%, var(--pk-navy-2) 60%, var(--pk-accent) 100%); }
    .pk-head-body { padding: 1.5rem 1.6rem; }
    .pk-title { font-size: 1.55rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; margin: 0 0 .85rem; color: var(--pk-navy); }
    .pk-tags { display: flex; flex-wrap: wrap; gap: .45rem; }
    .pk-tag { display: inline-flex; align-items: center; gap: .35rem; font-size: .78rem; padding: .3rem .7rem; border-radius: 999px;
        background: var(--pk-soft); color: #344054; border: 1px solid var(--pk-line); }
    .pk-tag.navy { background: #eaf0fa; color: var(--pk-navy-2); border-color: #cfdcf2; font-weight: 600; }
    .pk-btn { display: inline-flex; align-items: center; justify-content: center; gap: .5rem; border: 0; border-radius: 10px; padding: .7rem 1.2rem;
        font-weight: 600; font-size: .9rem; color: #fff; background: var(--pk-navy); transition: background .15s, transform .15s; }
    .pk-btn:hover { background: var(--pk-navy-2); transform: translateY(-1px); }
    .pk-btn.ghost { background: #fff; color: var(--pk-navy); border: 1px solid var(--pk-line); }
    .pk-btn.ghost:hover { background: var(--pk-soft); }
    .pk-btn.sm { padding: .45rem .9rem; font-size: .82rem; }
    .pk-last { font-size: .78rem; color: var(--pk-muted); margin-top: .5rem; }

    /* ---------- Ringkasan ---------- */
    .pk-stat { background: #fff; border: 1px solid var(--pk-line); border-radius: 14px; padding: 1rem 1.1rem; display: flex; gap: .85rem; align-items: center; height: 100%; }
    .pk-stat-ico { flex: 0 0 42px; height: 42px; border-radius: 12px; display: flex; align-items: center; justify-content: center; background: #eaf0fa; color: var(--pk-navy-2); }
    .pk-stat-ico.gold { background: #fbf2de; color: #9a6b0b; }
    .pk-stat-num { font-size: 1.5rem; font-weight: 700; line-height: 1.1; color: var(--pk-navy); }
    .pk-stat-num.txt { font-size: .98rem; line-height: 1.35; }
    .pk-stat-lbl { font-size: .76rem; color: var(--pk-muted); margin-top: .1rem; }

    /* ---------- Card ---------- */
    .pk-card { background: #fff; border: 1px solid var(--pk-line); border-radius: 16px; }
    .pk-card-h { display: flex; align-items: center; justify-content: space-between; gap: .75rem; padding: 1rem 1.25rem; border-bottom: 1px solid var(--pk-line); }
    .pk-card-h h2 { font-size: .98rem; font-weight: 700; margin: 0; color: var(--pk-navy); }
    .pk-card-h small { color: var(--pk-muted); font-size: .78rem; }
    .pk-card-b { padding: 1.25rem; }
    .pk-sec { font-size: .72rem; letter-spacing: .09em; text-transform: uppercase; font-weight: 700; color: var(--pk-muted); margin: 1.8rem 0 .75rem; display: flex; align-items: center; gap: .6rem; }
    .pk-sec::after { content: ""; flex: 1; height: 1px; background: var(--pk-line); }

    /* ---------- Rantai tanggung jawab (timeline) ---------- */
    .pk-chain { position: relative; margin: 0; padding: 0; list-style: none; }
    .pk-chain::before { content: ""; position: absolute; left: 19px; top: 14px; bottom: 14px; width: 2px; background: var(--pk-line); }
    .pk-node { position: relative; display: flex; gap: 1rem; padding: .7rem 0; }
    .pk-dot { position: relative; z-index: 1; flex: 0 0 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
        font-size: .8rem; font-weight: 700; background: #fff; border: 2px solid var(--pk-navy-2); color: var(--pk-navy-2); }
    .pk-dot.owner { background: var(--pk-navy); color: #fff; border-color: var(--pk-navy); }
    .pk-dot.city { border-color: var(--pk-accent); color: #9a6b0b; background: #fffaf0; }
    .pk-dot.kosong { border-style: dashed; border-color: #c5ccd8; color: #98a2b3; background: #fff; }
    .pk-node-body { flex: 1; min-width: 0; padding-top: .1rem; }
    .pk-role { font-size: .7rem; letter-spacing: .07em; text-transform: uppercase; color: var(--pk-muted); font-weight: 700; }
    .pk-name { font-weight: 600; font-size: .96rem; }
    .pk-sub { font-size: .83rem; color: var(--pk-muted); }
    .pk-pill { display: inline-block; font-size: .68rem; padding: .12rem .55rem; border-radius: 999px; font-weight: 600; vertical-align: middle; margin-left: .35rem;
        background: #f2f4f7; color: #475467; border: 1px solid var(--pk-line); }
    .pk-pill.biru { background: #eaf0fa; color: var(--pk-navy-2); border-color: #cfdcf2; }
    .pk-pill.hijau { background: #e7f6ef; color: var(--pk-ok); border-color: #bfe5d2; }
    .pk-pill.kuning { background: #fff4e5; color: var(--pk-warn); border-color: #f7d9ae; }

    /* ---------- Form ---------- */
    details.pk-form > summary { list-style: none; cursor: pointer; display: inline-flex; }
    details.pk-form > summary::-webkit-details-marker { display: none; }
    details.pk-form[open] > summary { margin-bottom: 1rem; }
    .pk-fgroup { background: var(--pk-soft); border: 1px solid var(--pk-line); border-radius: 12px; padding: .9rem 1rem; margin-bottom: .75rem; }
    .pk-fgroup .form-control { border-radius: 8px; border-color: #d5dbe5; font-size: .86rem; }
    .pk-fgroup .form-control:focus { border-color: var(--pk-navy-2); box-shadow: 0 0 0 3px rgba(22,64,122,.12); }

    /* ---------- Progress ---------- */
    .pk-meter { height: 8px; border-radius: 999px; background: #edf0f5; overflow: hidden; }
    .pk-meter > span { display: block; height: 100%; border-radius: 999px; background: linear-gradient(90deg, var(--pk-navy-2), #3b82c4); }
    .pk-bar { height: 6px; border-radius: 999px; background: #edf0f5; overflow: hidden; }
    .pk-bar > span { display: block; height: 100%; background: var(--pk-navy-2); border-radius: 999px; }

    /* ---------- Table ---------- */
    .pk-table { width: 100%; border-collapse: collapse; font-size: .88rem; }
    .pk-table th { font-size: .7rem; letter-spacing: .06em; text-transform: uppercase; color: var(--pk-muted); font-weight: 700; padding: .6rem .75rem; border-bottom: 1px solid var(--pk-line); text-align: left; background: var(--pk-soft); }
    .pk-table td { padding: .7rem .75rem; border-bottom: 1px solid #eef1f5; vertical-align: middle; }
    .pk-table tbody tr:hover { background: #fafbfd; }
    .pk-table tr:last-child td { border-bottom: 0; }
    .pk-empty { text-align: center; color: #98a2b3; padding: 1.6rem .5rem; font-size: .88rem; }
    .pk-note { font-size: .78rem; color: var(--pk-muted); }

    .pk-side { position: sticky; top: 1rem; }
    .pk-urusan { display: flex; flex-wrap: wrap; gap: .4rem; margin-top: .4rem; }
    .pk-urusan span { font-size: .78rem; padding: .28rem .65rem; border-radius: 8px; background: #eaf0fa; color: var(--pk-navy-2); font-weight: 500; }
    .pk-callout { background: #fffaf0; border: 1px solid #f1e0b8; border-radius: 12px; padding: .85rem 1rem; }
</style>

<div class="pk">

    <div class="pk-crumb mb-2">
        <a href="{{ route('pemetaan-kewenangan.index') }}">Pemetaan Kewenangan</a> &nbsp;/&nbsp; Detail dataset
    </div>

    {{-- ================= HEADER ================= --}}
    <div class="pk-head mb-3">
        <div class="pk-head-bar"></div>
        <div class="pk-head-body">
            <div class="row g-3 align-items-center">
                <div class="col-lg-8">
                    <h1 class="pk-title">{{ $namaDataset }}</h1>
                    <div class="pk-tags">
                        <span class="pk-tag navy">{{ $dataset->nama_opd ?: 'OPD belum ditentukan' }}</span>
                        @if ($dataset->kode_opd)
                            <span class="pk-tag">Kode {{ $dataset->kode_opd }}</span>
                        @endif
                        @if ($dataset->nama_sektor)
                            <span class="pk-tag">Sektor {{ $dataset->nama_sektor }}</span>
                        @endif
                        @if ($dataset->bidang)
                            <span class="pk-tag">{{ $dataset->bidang }}</span>
                        @endif
                    </div>
                </div>
                <div class="col-lg-4 text-lg-end">
                    <form method="POST" action="{{ route('pemetaan-kewenangan.jalankan-otomatis', $dataset->id) }}">
                        @csrf
                        <button type="submit" class="pk-btn">Jalankan Pemetaan Otomatis</button>
                    </form>
                    <div class="pk-last">
                        @if ($hasilOtomatis['waktu'])
                            Terakhir dipetakan {{ \Carbon\Carbon::parse($hasilOtomatis['waktu'])->format('d M Y, H:i') }}
                        @else
                            Belum pernah dipetakan
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="alert alert-danger">{{ session('error') }}</div>
    @endif

    {{-- ================= RINGKASAN ================= --}}
    <div class="row g-3">
        <div class="col-6 col-lg-3">
            <div class="pk-stat">
                <div class="pk-stat-ico">{!! $ikon($ikonUsers) !!}</div>
                <div><div class="pk-stat-num">{{ $jumlahTerkait }}</div><div class="pk-stat-lbl">OPD pendukung</div></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pk-stat">
                <div class="pk-stat-ico">{!! $ikon($ikonLink) !!}</div>
                <div><div class="pk-stat-num">{{ $jumlahPengguna }}</div><div class="pk-stat-lbl">OPD pengguna data</div></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pk-stat">
                <div class="pk-stat-ico">{!! $ikon($ikonCopy) !!}</div>
                <div><div class="pk-stat-num">{{ $jumlahSama }}</div><div class="pk-stat-lbl">Dataset bernama sama</div></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="pk-stat">
                <div class="pk-stat-ico gold">{!! $ikon($ikonTag) !!}</div>
                <div>
                    <div class="pk-stat-num txt">{{ $kewenangan['topik']->nama ?? 'Belum terklasifikasi' }}</div>
                    <div class="pk-stat-lbl">Topik terdeteksi</div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3 mt-1">

        {{-- ================= KOLOM UTAMA ================= --}}
        <div class="col-lg-8">

            <div class="pk-sec">Rantai tanggung jawab data</div>
            <div class="pk-card">
                <div class="pk-card-h">
                    <h2>Siapa yang memiliki dan mengurus data ini</h2>
                    <small>Urut dari pembina sampai pengelola</small>
                </div>
                <div class="pk-card-b">
                    <ol class="pk-chain">

                        <li class="pk-node">
                            <div class="pk-dot city">PD</div>
                            <div class="pk-node-body">
                                <div class="pk-role">Pembina Data</div>
                                <div class="pk-name">{{ $pejabat['pembina_data'] }}</div>
                                <div class="pk-sub">Tingkat kota &middot; berlaku untuk semua dataset</div>
                            </div>
                        </li>

                        <li class="pk-node">
                            <div class="pk-dot city">WD</div>
                            <div class="pk-node-body">
                                <div class="pk-role">Walidata</div>
                                <div class="pk-name">{{ $pejabat['walidata_kota'] }}</div>
                                <div class="pk-sub">Tingkat kota &middot; berlaku untuk semua dataset</div>
                            </div>
                        </li>

                        <li class="pk-node">
                            <div class="pk-dot owner">{{ Str::upper(Str::substr($dataset->singkatan ?: ($dataset->nama_opd ?: '?'), 0, 2)) }}</div>
                            <div class="pk-node-body">
                                <div class="pk-role">Produsen Data (Pemilik)</div>
                                <div class="pk-name">{{ $dataset->nama_opd ?: '-' }}</div>
                                <div class="pk-sub">OPD yang menghasilkan dataset ini</div>
                            </div>
                        </li>

                        @foreach ($labelPeran as $kunci => [$label, $ket])
                            @php
                                $p = $pejabat['opd'][$kunci];
                                $nama = trim((string) ($p->nama ?? ''));
                                $kata = $nama !== '' ? preg_split('/\s+/', preg_replace('/^(dr\.?|drs\.?|ir\.?|h\.?|hj\.?)\s+/i', '', $nama)) : [];
                                $inisial = $nama !== '' ? Str::upper(Str::substr($kata[0], 0, 1) . (isset($kata[1]) ? Str::substr($kata[1], 0, 1) : '')) : '?';
                            @endphp
                            <li class="pk-node">
                                <div class="pk-dot {{ $nama !== '' ? '' : 'kosong' }}">{{ $inisial }}</div>
                                <div class="pk-node-body">
                                    <div class="pk-role">{{ $label }}</div>
                                    @if ($p)
                                        <div class="pk-name">
                                            {{ $nama !== '' ? $nama : 'Nama belum diisi' }}
                                            <span class="pk-pill {{ $p->sumber === 'dataset' ? 'biru' : '' }}">{{ PemetaanOtomatisService::LABEL_SUMBER[$p->sumber] }}</span>
                                        </div>
                                        @if ($p->jabatan)
                                            <div class="pk-sub">{{ $p->jabatan }}</div>
                                        @endif
                                        @if ($p->nip)
                                            <div class="pk-sub">NIP {{ $p->nip }}</div>
                                        @endif
                                        @if ($p->kontak)
                                            <div class="pk-sub">{{ $p->kontak }}</div>
                                        @endif
                                    @else
                                        <div class="pk-name text-muted">Belum diisi <span class="pk-pill kuning">Perlu dilengkapi</span></div>
                                        <div class="pk-sub">{{ $ket }}</div>
                                    @endif
                                </div>
                            </li>
                        @endforeach
                    </ol>

                    <hr class="my-3" style="border-color: var(--pk-line); opacity: 1;">

                    @if ($pejabatKhusus === null)
                        <div class="pk-callout pk-note">
                            Jalankan <code>dataset_pejabat.sql</code> agar pejabat bisa diatur per dataset.
                        </div>
                    @else
                        <details class="pk-form" @if ($errors->any()) open @endif>
                            <summary><span class="pk-btn ghost sm">Atur pejabat khusus dataset ini</span></summary>

                            <form method="POST" action="{{ route('pemetaan-kewenangan.pejabat.simpan', $dataset->id) }}">
                                @csrf

                                @foreach ($labelPeran as $kunci => [$label, $ket])
                                    @php $k = $pejabatKhusus->get($kunci); @endphp
                                    <div class="pk-fgroup">
                                        <div class="pk-role mb-2">{{ $label }}</div>
                                        <div class="row g-2">
                                            <div class="col-md-6">
                                                <input type="text" name="pejabat[{{ $kunci }}][nama]" class="form-control"
                                                       placeholder="Nama lengkap" value="{{ old("pejabat.$kunci.nama", $k->nama ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <input type="text" name="pejabat[{{ $kunci }}][jabatan]" class="form-control"
                                                       placeholder="Jabatan, mis. Kepala Bidang Kesmas" value="{{ old("pejabat.$kunci.jabatan", $k->jabatan ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <input type="text" name="pejabat[{{ $kunci }}][nip]" class="form-control"
                                                       placeholder="NIP" value="{{ old("pejabat.$kunci.nip", $k->nip ?? '') }}">
                                            </div>
                                            <div class="col-md-6">
                                                <input type="text" name="pejabat[{{ $kunci }}][kontak]" class="form-control"
                                                       placeholder="Kontak (HP / email)" value="{{ old("pejabat.$kunci.kontak", $k->kontak ?? '') }}">
                                            </div>
                                        </div>
                                    </div>
                                @endforeach

                                <div class="pk-note mb-3">Kosongkan semua isian suatu peran untuk kembali ke default (bidang / OPD).</div>
                                <button type="submit" class="pk-btn sm">Simpan pejabat dataset</button>
                            </form>
                        </details>
                    @endif
                </div>
            </div>

            {{-- ===== Keterkaitan ===== --}}
            <div class="pk-sec">Keterkaitan dengan OPD lain</div>
            <div class="row g-3">
                <div class="col-md-6">
                    <div class="pk-card h-100">
                        <div class="pk-card-h"><h2>OPD pendukung</h2><small>{{ $jumlahTerkait }} OPD</small></div>
                        @if ($opdTerkait->isEmpty())
                            <div class="pk-empty">Tidak ada OPD pendukung yang teridentifikasi.</div>
                        @else
                            <table class="pk-table">
                                <thead><tr><th>OPD</th><th>Dasar</th></tr></thead>
                                <tbody>
                                    @foreach ($opdTerkait as $t)
                                        <tr>
                                            <td>
                                                {{ $t->nama_opd_terkait }}
                                                @if ($t->kode_opd_terkait)
                                                    <div class="pk-note">{{ $t->kode_opd_terkait }}</div>
                                                @endif
                                            </td>
                                            <td class="pk-note">{{ $t->dasar_relasi }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                            <div class="px-3 py-2"><span class="pk-pill kuning" style="margin-left:0">Kandidat, belum diverifikasi</span></div>
                        @endif
                    </div>
                </div>

                <div class="col-md-6">
                    <div class="pk-card h-100">
                        <div class="pk-card-h"><h2>Data {{ $dataset->singkatan ?: $dataset->nama_opd }} dipakai oleh</h2><small>{{ $jumlahPengguna }} OPD</small></div>
                        @if ($dipakaiOleh->isEmpty())
                            <div class="pk-empty">Belum ada OPD lain yang mencantumkan OPD ini sebagai pendukung.</div>
                        @else
                            @php $maks = max(1, (int) $dipakaiOleh->max('jumlah_dataset')); @endphp
                            <table class="pk-table">
                                <thead><tr><th>OPD pengguna</th><th style="width: 40%;">Dataset</th></tr></thead>
                                <tbody>
                                    @foreach ($dipakaiOleh as $u)
                                        <tr>
                                            <td>{{ $u->nama_opd_pemilik }}</td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="pk-bar flex-grow-1"><span style="width: {{ ($u->jumlah_dataset / $maks) * 100 }}%"></span></div>
                                                    <span class="pk-note">{{ $u->jumlah_dataset }}</span>
                                                </div>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @endif
                    </div>
                </div>
            </div>

            {{-- ===== Dataset serupa ===== --}}
            <div class="pk-sec">Dataset serupa</div>
            <div class="pk-card">
                <div class="pk-card-h"><h2>Dataset bernama sama di OPD lain</h2><small>{{ $jumlahSama }} dataset</small></div>
                @if ($datasetSama->isEmpty())
                    <div class="pk-empty">Tidak ditemukan dataset bernama sama di OPD lain.</div>
                @else
                    <div class="table-responsive">
                        <table class="pk-table">
                            <thead><tr><th>Nama dataset</th><th>OPD</th><th style="width: 90px;"></th></tr></thead>
                            <tbody>
                                @foreach ($datasetSama as $s)
                                    <tr>
                                        <td>{{ $s->nama_data_sektoral ?: $s->nama_statistik }}</td>
                                        <td>{{ $s->nama_opd ?: '-' }}</td>
                                        <td class="text-end">
                                            <a href="{{ route('pemetaan-kewenangan.show', $s->id) }}" class="pk-btn ghost sm text-decoration-none">Detail</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                    <div class="px-3 py-2 pk-note">Kesamaan nama belum tentu duplikasi. Periksa definisi, periode, dan cakupannya.</div>
                @endif
            </div>

            {{-- ===== Hasil otomatis ===== --}}
            <div class="pk-sec">Hasil pemetaan otomatis</div>
            @if (!$hasilOtomatis['tersedia'])
                <div class="pk-callout pk-note">
                    Tabel <code>dataset_pemetaan</code> belum dibuat. Jalankan <code>dataset_pemetaan.sql</code> dulu.
                </div>
            @elseif ($hasilOtomatis['baris']->isEmpty())
                <div class="pk-card"><div class="pk-empty">Belum ada hasil. Klik <strong>Jalankan Pemetaan Otomatis</strong> di bagian atas.</div></div>
            @else
                @foreach ($labelJenis as $jenis => $judul)
                    @php $isi = $hasilOtomatis['baris']->get($jenis, collect()); @endphp
                    <div class="pk-card {{ $loop->first ? '' : 'mt-3' }}">
                        <div class="pk-card-h"><h2>{{ $judul }}</h2><small>{{ $isi->count() }} baris</small></div>
                        @if ($isi->isEmpty())
                            <div class="pk-empty">Tidak ada.</div>
                        @else
                            <div class="table-responsive">
                                <table class="pk-table">
                                    <thead><tr><th style="width: 22%;">Peran</th><th style="width: 28%;">OPD</th><th>Keterangan</th></tr></thead>
                                    <tbody>
                                        @foreach ($isi as $r)
                                            <tr>
                                                <td class="fw-semibold">{{ Str::headline($r->peran ?? '-') }}</td>
                                                <td>{{ $r->nama_opd ?: '-' }}</td>
                                                <td class="pk-note" style="font-size: .84rem;">
                                                    {{ $r->keterangan }}
                                                    @if ($r->skor !== null)
                                                        <span class="pk-pill biru">{{ $r->skor }}%</span>
                                                    @endif
                                                    @if ($r->dataset_terkait_id)
                                                        <a href="{{ route('pemetaan-kewenangan.show', $r->dataset_terkait_id) }}" class="ms-1">Lihat dataset</a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </div>

        {{-- ================= SIDEBAR ================= --}}
        <div class="col-lg-4">
            <div class="pk-side">

                <div class="pk-sec">Kelengkapan</div>
                <div class="pk-card mb-3">
                    <div class="pk-card-b">
                        <div class="d-flex justify-content-between align-items-end mb-2">
                            <div>
                                <div class="pk-stat-num">{{ $persenLengkap }}%</div>
                                <div class="pk-stat-lbl">Pejabat dataset terisi</div>
                            </div>
                            <span class="pk-pill {{ $persenLengkap === 100 ? 'hijau' : 'kuning' }}" style="margin-left:0">
                                {{ $terisi }} dari {{ count($labelPeran) }} peran
                            </span>
                        </div>
                        <div class="pk-meter"><span style="width: {{ $persenLengkap }}%"></span></div>
                        @if ($persenLengkap < 100)
                            <div class="pk-note mt-2">Lengkapi nama pejabat lewat tombol "Atur pejabat khusus dataset ini".</div>
                        @endif
                    </div>
                </div>

                <div class="pk-sec" style="margin-top: 1.2rem;">Kewenangan urusan</div>
                <div class="pk-card">
                    <div class="pk-card-b">
                        <div class="pk-role">Urusan (dari file)</div>
                        <div class="mb-3">{{ $dataset->urusan ?: '-' }}</div>

                        @if (!$kewenangan['tersedia'])
                            <div class="pk-callout pk-note">Data kewenangan (tabel <code>kew_*</code>) belum di-import.</div>
                        @else
                            <div class="pk-role">Urusan yang dipegang OPD ini</div>
                            @if ($kewenangan['urusan_opd']->isNotEmpty())
                                <div class="pk-urusan mb-3">
                                    @foreach ($kewenangan['urusan_opd'] as $urusan)
                                        <span>{{ $urusan }}</span>
                                    @endforeach
                                </div>
                            @else
                                <div class="pk-note mb-3">OPD belum tercocokkan dengan data kewenangan (periksa kolom singkatan OPD).</div>
                            @endif

                            @if ($kewenangan['opd_berwenang'])
                                <div class="pk-callout mb-3">
                                    <div class="pk-role">OPD berwenang (usulan)</div>
                                    <div class="pk-name">{{ $kewenangan['opd_berwenang']->opd_utama }}</div>
                                    <div class="pk-sub">
                                        {{ $kewenangan['opd_berwenang']->dominasi_persen }}% data pada topik ini
                                        <span class="pk-pill {{ $kewenangan['opd_berwenang']->status === 'Jelas' ? 'hijau' : 'kuning' }}">{{ $kewenangan['opd_berwenang']->status }}</span>
                                    </div>
                                </div>
                            @endif

                            @if ($kewenangan['dominasi']->isNotEmpty())
                                <div class="pk-role mb-2">Sebaran OPD pada topik ini</div>
                                @foreach ($kewenangan['dominasi'] as $d)
                                    <div class="d-flex justify-content-between pk-note" style="color: var(--pk-ink);">
                                        <span>{{ $d->opd }}</span>
                                        <span class="pk-note">{{ $d->jumlah_data }} &middot; {{ $d->dominasi_persen }}%</span>
                                    </div>
                                    <div class="pk-bar mb-2"><span style="width: {{ min(100, (float) $d->dominasi_persen) }}%"></span></div>
                                @endforeach
                            @endif

                            <div class="pk-note mt-2">"OPD berwenang" adalah usulan dari jumlah data per topik, bukan dasar hukum. Verifikasi dengan SK/Probis.</div>
                        @endif
                    </div>
                </div>

            </div>
        </div>
    </div>

</div>
@endsection