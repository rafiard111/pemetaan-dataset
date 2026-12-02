@extends('layouts.app')

@section('content')
@php
    $search = request('search', '');
    $halaman = $datasets->currentPage();
    $terakhir = $datasets->lastPage();

    // Jendela nomor halaman: 1 ... (h-2 .. h+2) ... terakhir
    $nomor = collect([1, $terakhir]);
    for ($i = $halaman - 2; $i <= $halaman + 2; $i++) {
        if ($i >= 1 && $i <= $terakhir) {
            $nomor->push($i);
        }
    }
    $nomor = $nomor->unique()->sort()->values();
@endphp

<style>
    .pl {
        --pl-navy: #0c2a4d;
        --pl-navy-2: #16407a;
        --pl-accent: #c8962e;
        --pl-ink: #172033;
        --pl-muted: #667085;
        --pl-line: #e4e8ef;
        --pl-soft: #f5f7fb;
        max-width: 1240px; margin: 0 auto; padding: 1rem 1.25rem 3rem;
        color: var(--pl-ink);
    }
    .pl * { box-sizing: border-box; }
    .pl-crumb { font-size: .8rem; color: var(--pl-muted); margin-bottom: .5rem; }
    .pl-head { background: #fff; border: 1px solid var(--pl-line); border-radius: 16px; overflow: hidden; margin-bottom: 1rem; }
    .pl-head-bar { height: 4px; background: linear-gradient(90deg, var(--pl-navy) 0%, var(--pl-navy-2) 60%, var(--pl-accent) 100%); }
    .pl-head-body { padding: 1.4rem 1.6rem; display: flex; flex-wrap: wrap; gap: 1rem; justify-content: space-between; align-items: center; }
    .pl-title { font-size: 1.5rem; font-weight: 700; letter-spacing: -.01em; margin: 0 0 .25rem; color: var(--pl-navy); }
    .pl-sub { margin: 0; color: var(--pl-muted); font-size: .9rem; max-width: 640px; }
    .pl-total { text-align: right; }
    .pl-total b { display: block; font-size: 1.8rem; line-height: 1.1; color: var(--pl-navy); }
    .pl-total span { font-size: .76rem; color: var(--pl-muted); }

    .pl-card { background: #fff; border: 1px solid var(--pl-line); border-radius: 16px; overflow: hidden; }
    .pl-tools { padding: 1rem 1.25rem; border-bottom: 1px solid var(--pl-line); display: flex; flex-wrap: wrap; gap: .6rem; align-items: center; }
    .pl-search { flex: 1 1 320px; display: flex; gap: .5rem; }
    .pl-input { flex: 1; padding: .6rem .9rem; border: 1px solid #d5dbe5; border-radius: 10px; font-size: .9rem; color: var(--pl-ink); background: #fff; outline: 0; }
    .pl-input:focus { border-color: var(--pl-navy-2); box-shadow: 0 0 0 3px rgba(22,64,122,.12); }
    .pl-btn { display: inline-flex; align-items: center; justify-content: center; border: 0; border-radius: 10px; padding: .6rem 1.1rem; font-weight: 600; font-size: .88rem;
        background: var(--pl-navy); color: #fff; cursor: pointer; text-decoration: none; transition: background .15s; }
    .pl-btn:hover { background: var(--pl-navy-2); color: #fff; }
    .pl-btn.ghost { background: #fff; color: var(--pl-navy); border: 1px solid var(--pl-line); }
    .pl-btn.ghost:hover { background: var(--pl-soft); color: var(--pl-navy); }
    .pl-btn.sm { padding: .4rem .85rem; font-size: .8rem; }
    .pl-hasil { font-size: .82rem; color: var(--pl-muted); }

    .pl-wrap { overflow-x: auto; }
    .pl-table { width: 100%; border-collapse: collapse; font-size: .88rem; }
    .pl-table th { font-size: .7rem; letter-spacing: .06em; text-transform: uppercase; color: var(--pl-muted); font-weight: 700; padding: .7rem 1rem; text-align: left; background: var(--pl-soft); border-bottom: 1px solid var(--pl-line); white-space: nowrap; }
    .pl-table td { padding: .85rem 1rem; border-bottom: 1px solid #eef1f5; vertical-align: top; }
    .pl-table tbody tr:hover { background: #fafbfd; }
    .pl-table tbody tr:last-child td { border-bottom: 0; }
    .pl-no { color: var(--pl-muted); width: 56px; }
    .pl-nama { font-weight: 600; color: var(--pl-navy); }
    .pl-opd { display: inline-block; font-size: .76rem; font-weight: 600; padding: .22rem .65rem; border-radius: 999px; background: #eaf0fa; color: var(--pl-navy-2); border: 1px solid #cfdcf2; }
    .pl-clamp { display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden; color: #475467; font-size: .84rem; max-width: 280px; }
    .pl-muted { color: #98a2b3; }
    .pl-empty { text-align: center; padding: 3rem 1rem; color: var(--pl-muted); }
    .pl-empty b { display: block; color: var(--pl-ink); font-size: 1rem; margin-bottom: .25rem; }

    .pl-foot { padding: .9rem 1.25rem; border-top: 1px solid var(--pl-line); display: flex; flex-wrap: wrap; gap: .75rem; justify-content: space-between; align-items: center; }
    .pl-pager { display: flex; flex-wrap: wrap; gap: .3rem; align-items: center; }
    .pl-pg { min-width: 36px; height: 36px; padding: 0 .65rem; display: inline-flex; align-items: center; justify-content: center; border-radius: 9px; border: 1px solid var(--pl-line);
        background: #fff; color: var(--pl-ink); font-size: .85rem; text-decoration: none; }
    a.pl-pg:hover { background: var(--pl-soft); }
    .pl-pg.aktif { background: var(--pl-navy); border-color: var(--pl-navy); color: #fff; font-weight: 700; }
    .pl-pg.mati { color: #c0c6d1; background: var(--pl-soft); }
    .pl-gap { color: var(--pl-muted); padding: 0 .2rem; }
</style>

<div class="pl">

    <div class="pl-crumb">Pemetaan Kewenangan</div>

    <div class="pl-head">
        <div class="pl-head-bar"></div>
        <div class="pl-head-body">
            <div>
                <h1 class="pl-title">Pemetaan Kewenangan Dataset</h1>
                <p class="pl-sub">Telusuri dataset OPD, lalu buka detailnya untuk melihat pemilik, penandatangan, pengelola, OPD pendukung, dan keterkaitannya.</p>
            </div>
            <div class="pl-total">
                <b>{{ number_format($datasets->total(), 0, ',', '.') }}</b>
                <span>{{ $search !== '' ? 'dataset ditemukan' : 'dataset terdaftar' }}</span>
            </div>
        </div>
    </div>

    <div class="pl-card">

        <div class="pl-tools">
            <form method="GET" action="{{ route('pemetaan-kewenangan.index') }}" class="pl-search">
                <input type="text" name="search" value="{{ $search }}" class="pl-input"
                       placeholder="Cari nama dataset, nama OPD, atau singkatan OPD…">
                <button type="submit" class="pl-btn">Cari</button>
                @if ($search !== '')
                    <a href="{{ route('pemetaan-kewenangan.index') }}" class="pl-btn ghost">Reset</a>
                @endif
            </form>
            @if ($datasets->total() > 0)
                <div class="pl-hasil">
                    Menampilkan {{ $datasets->firstItem() }}–{{ $datasets->lastItem() }} dari {{ number_format($datasets->total(), 0, ',', '.') }}
                </div>
            @endif
        </div>

        @if ($datasets->isEmpty())
            <div class="pl-empty">
                <b>Tidak ada dataset yang cocok</b>
                @if ($search !== '')
                    Coba kata kunci lain, atau hapus pencarian untuk melihat semua dataset.
                @else
                    Belum ada dataset yang diimpor.
                @endif
            </div>
        @else
            <div class="pl-wrap">
                <table class="pl-table">
                    <thead>
                        <tr>
                            <th>No</th>
                            <th>Nama dataset</th>
                            <th>OPD</th>
                            <th>Urusan</th>
                            <th>Bidang</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($datasets as $dataset)
                            <tr>
                                <td class="pl-no">{{ $datasets->firstItem() + $loop->index }}</td>
                                <td class="pl-nama">{{ $dataset->nama_data_sektoral ?: $dataset->nama_statistik }}</td>
                                <td>
                                    @if ($dataset->nama_opd)
                                        <span class="pl-opd">{{ $dataset->nama_opd }}</span>
                                    @else
                                        <span class="pl-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($dataset->urusan)
                                        <span class="pl-clamp" title="{{ $dataset->urusan }}">{{ $dataset->urusan }}</span>
                                    @else
                                        <span class="pl-muted">-</span>
                                    @endif
                                </td>
                                <td>
                                    @if ($dataset->bidang)
                                        <span class="pl-clamp" title="{{ $dataset->bidang }}">{{ $dataset->bidang }}</span>
                                    @else
                                        <span class="pl-muted">-</span>
                                    @endif
                                </td>
                                <td style="text-align: right; white-space: nowrap;">
                                    <a href="{{ route('pemetaan-kewenangan.show', $dataset->id) }}" class="pl-btn ghost sm">Detail</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            @if ($terakhir > 1)
                <div class="pl-foot">
                    <div class="pl-hasil">Halaman {{ $halaman }} dari {{ $terakhir }}</div>

                    <nav class="pl-pager" aria-label="Navigasi halaman">
                        @if ($datasets->onFirstPage())
                            <span class="pl-pg mati">&lsaquo; Sebelumnya</span>
                        @else
                            <a class="pl-pg" href="{{ $datasets->previousPageUrl() }}">&lsaquo; Sebelumnya</a>
                        @endif

                        @foreach ($nomor as $n)
                            @if (!$loop->first && $n - $nomor[$loop->index - 1] > 1)
                                <span class="pl-gap">…</span>
                            @endif

                            @if ($n === $halaman)
                                <span class="pl-pg aktif">{{ $n }}</span>
                            @else
                                <a class="pl-pg" href="{{ $datasets->url($n) }}">{{ $n }}</a>
                            @endif
                        @endforeach

                        @if ($datasets->hasMorePages())
                            <a class="pl-pg" href="{{ $datasets->nextPageUrl() }}">Berikutnya &rsaquo;</a>
                        @else
                            <span class="pl-pg mati">Berikutnya &rsaquo;</span>
                        @endif
                    </nav>
                </div>
            @endif
        @endif
    </div>

</div>
@endsection