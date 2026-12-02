@extends('layouts.app')

@section('content')
<style>
    .kew-wrap{max-width:1400px;margin:0 auto;padding:24px;color:#172033}
    .kew-head{display:flex;justify-content:space-between;gap:16px;align-items:center;flex-wrap:wrap;margin-bottom:22px}
    .kew-title{font-size:26px;font-weight:750;margin:0}
    .kew-sub{color:#667085;margin:6px 0 0}
    .kew-grid{display:grid;grid-template-columns:repeat(4,minmax(0,1fr));gap:14px;margin-bottom:22px}
    .kew-card{background:#fff;border:1px solid #e6eaf0;border-radius:14px;padding:18px;box-shadow:0 3px 12px rgba(16,24,40,.04)}
    .kew-label{font-size:13px;color:#667085;margin-bottom:8px}
    .kew-number{font-size:28px;font-weight:750;line-height:1.2}
    .kew-section{margin:22px 0}
    .kew-section h2{font-size:19px;font-weight:700;margin:0 0 12px}
    .kew-table-wrap{overflow-x:auto;border:1px solid #e6eaf0;border-radius:12px;background:#fff}
    .kew-table{width:100%;border-collapse:collapse;min-width:700px}
    .kew-table th,.kew-table td{padding:11px 13px;border-bottom:1px solid #edf0f4;text-align:left;font-size:13px;vertical-align:top}
    .kew-table th{background:#f8fafc;color:#475467;font-weight:700;white-space:nowrap}
    .kew-table tr:last-child td{border-bottom:0}
    .kew-badge{display:inline-block;padding:4px 8px;border-radius:999px;background:#eef4ff;color:#344e9a;font-size:12px}
    .kew-empty{padding:18px;color:#667085}
    @media(max-width:900px){.kew-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}
    @media(max-width:520px){.kew-wrap{padding:14px}.kew-grid{grid-template-columns:1fr 1fr}.kew-number{font-size:22px}.kew-title{font-size:22px}}
</style>

<div class="kew-wrap">
    <div class="kew-head">
        <div>
            <h1 class="kew-title">Kewenangan &amp; Relasi OPD</h1>
            <p class="kew-sub">Ringkasan kewenangan urusan, topik data, dan hubungan antar-OPD.</p>
        </div>
    </div>

    <div class="kew-grid">
        <div class="kew-card">
            <div class="kew-label">Jumlah OPD</div>
            <div class="kew-number">{{ number_format($ringkasan['opd'], 0, ',', '.') }}</div>
        </div>
        <div class="kew-card">
            <div class="kew-label">Data sektoral</div>
            <div class="kew-number">{{ number_format($ringkasan['data_sektoral'], 0, ',', '.') }}</div>
        </div>
        <div class="kew-card">
            <div class="kew-label">Domain topik</div>
            <div class="kew-number">{{ number_format($ringkasan['domain'], 0, ',', '.') }}</div>
        </div>
        <div class="kew-card">
            <div class="kew-label">Relasi data pendukung</div>
            <div class="kew-number">{{ number_format($ringkasan['relasi'], 0, ',', '.') }}</div>
        </div>
    </div>

    <section class="kew-section">
        <h2>Topik dan OPD utama (usulan)</h2>
        <div class="kew-table-wrap">
            <table class="kew-table">
                <thead>
                    <tr>
                        <th>Topik</th>
                        <th>OPD utama (usulan)</th>
                        <th>Jumlah data</th>
                        <th>Total data topik</th>
                        <th>Dominasi</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($topikUtama as $item)
                        <tr>
                            <td>{{ $item->domain_topik }}</td>
                            <td>{{ $item->opd_utama }}</td>
                            <td>{{ number_format($item->jumlah_data, 0, ',', '.') }}</td>
                            <td>{{ number_format($item->total_domain, 0, ',', '.') }}</td>
                            <td>{{ $item->dominasi_persen }}%</td>
                            <td><span class="kew-badge">{{ $item->status }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="kew-empty">Belum ada data topik. Pastikan SQL sudah berhasil di-import.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <p class="kew-sub">OPD utama adalah usulan hasil perhitungan jumlah data, bukan penetapan kewenangan hukum.</p>
    </section>

    <section class="kew-section">
        <h2>Relasi produsen → OPD pendukung</h2>
        <div class="kew-table-wrap">
            <table class="kew-table">
                <thead>
                    <tr>
                        <th>OPD produsen</th>
                        <th>OPD pendukung</th>
                        <th>Jumlah data terkait</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($relasiTerkuat as $item)
                        <tr>
                            <td>{{ $item->produsen }}</td>
                            <td>{{ $item->pendukung }}</td>
                            <td>{{ number_format($item->jumlah_data, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="kew-empty">Belum ada relasi OPD yang tercatat.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    <section class="kew-section">
        <h2>Ringkasan per OPD</h2>
        <div class="kew-table-wrap">
            <table class="kew-table">
                <thead>
                    <tr>
                        <th>OPD</th>
                        <th>Data diproduksi</th>
                        <th>Data butuh pendukung</th>
                        <th>Jumlah OPD pendukung</th>
                        <th>Kali menjadi pendukung</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($ringkasanOpd as $item)
                        <tr>
                            <td>{{ $item->opd }}</td>
                            <td>{{ number_format($item->jumlah_data_diproduksi, 0, ',', '.') }}</td>
                            <td>{{ number_format($item->data_butuh_pendukung, 0, ',', '.') }}</td>
                            <td>{{ number_format($item->jumlah_opd_pendukung, 0, ',', '.') }}</td>
                            <td>{{ number_format($item->kali_menjadi_pendukung, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="kew-empty">Belum ada ringkasan OPD.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
