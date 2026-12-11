@extends('layouts.admin')

@section('title', 'Laporan')

@section('content')
@php
    use App\Models\Pembayaran;
    use App\Models\Pesanan;
    use App\Support\FormatHelper;

    $statusMap = [
        Pesanan::STATUS_MENUNGGU_PEMBAYARAN => ['Menunggu pembayaran', 'c-wait'],
        Pesanan::STATUS_DIVERIFIKASI        => ['Diverifikasi', 'c-ok'],
        Pesanan::STATUS_DIPROSES            => ['Diproses', 'c-prog'],
        Pesanan::STATUS_SELESAI             => ['Selesai', 'c-done'],
        Pesanan::STATUS_DIBATALKAN          => ['Dibatalkan', 'c-off'],
    ];

    $menuList = [
        'transaksi' => 'Daftar Transaksi Pesanan',
        'produk'    => 'Penjualan per Produk',
        'kategori'  => 'Penjualan per Kategori',
        'pelanggan' => 'Pelanggan Teratas',
        'status'    => 'Rekap Status Pesanan',
    ];

    $periodeList = [
        'semua'     => 'Semua waktu',
        'hari_ini'  => 'Hari ini',
        '7_hari'    => '7 hari terakhir',
        'bulan_ini' => 'Bulan ini',
        'tahun_ini' => 'Tahun ini',
    ];
@endphp

<div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px">
    <div>
        <h1 style="font-size:28px">Laporan</h1>
        <p class="muted" style="margin-top:4px;font-size:14px">
            Ringkasan penjualan dan transaksi untuk periode: <strong>{{ $labelPeriode }}</strong>.
        </p>
    </div>
    <div class="no-print" style="display:flex;flex-wrap:wrap;gap:8px">
        <a class="btn btn-s btn-sm" href="{{ route('admin.laporan.csv', ['periode' => $periodeAktif]) }}">Unduh CSV</a>
        <button type="button" class="btn btn-p btn-sm" onclick="window.print()">Cetak / PDF</button>
    </div>
</div>

{{-- Filter Dropdown Sederhana (Menu & Periode) --}}
<form method="GET" action="{{ route('admin.laporan.index') }}" class="card no-print" style="padding:16px;display:flex;flex-wrap:wrap;gap:14px;align-items:flex-end">
    <div style="flex:1 1 220px">
        <label for="menu">Pilih menu laporan</label>
        <select id="menu" name="menu" onchange="this.form.submit()" style="height:42px">
            @foreach ($menuList as $key => $label)
                <option value="{{ $key }}" {{ $menuAktif === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div style="flex:1 1 200px">
        <label for="periode">Pilih periode</label>
        <select id="periode" name="periode" onchange="this.form.submit()" style="height:42px">
            @foreach ($periodeList as $key => $label)
                <option value="{{ $key }}" {{ $periodeAktif === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    @if ($menuAktif !== 'transaksi' || $periodeAktif !== 'semua')
        <a href="{{ route('admin.laporan.index') }}" class="btn btn-s" style="min-height:42px">Reset</a>
    @endif
</form>

{{-- 4 Kartu Ringkasan Utama --}}
<div class="kpi-grid">
    <div class="card kpi-card">
        <div class="kpi-label">Pendapatan terkonfirmasi</div>
        <div class="kpi-value" style="color:#0B3B37">{{ FormatHelper::rupiah($pendapatanTerkonfirmasi) }}</div>
        <div class="kpi-sub">{{ $jumlahPesananTerkonfirmasi }} pesanan sudah dibayar</div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-label">Pakaian terjual</div>
        <div class="kpi-value">{{ number_format($totalPcsTerjual, 0, ',', '.') }} pcs</div>
        <div class="kpi-sub">Rata-rata {{ FormatHelper::rupiah($rataRataTransaksi) }} / pesanan</div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-label">Total pesanan</div>
        <div class="kpi-value">{{ number_format($totalPesananPeriode, 0, ',', '.') }}</div>
        <div class="kpi-sub">{{ $statusSummary[Pesanan::STATUS_SELESAI]['jumlah'] }} selesai · {{ $statusSummary[Pesanan::STATUS_DIBATALKAN]['jumlah'] }} batal</div>
    </div>

    <div class="card kpi-card">
        <div class="kpi-label">Produk &amp; pelanggan</div>
        <div class="kpi-value">{{ $totalPelanggan }} pelanggan</div>
        <div class="kpi-sub">{{ $produkTampil }} produk tampil · {{ number_format($totalStokPcs, 0, ',', '.') }} pcs stok</div>
    </div>
</div>

{{-- Diagram Batang Utama --}}
<section class="card" style="padding:20px">
    <div style="margin-bottom:14px">
        <h2 style="font-size:17px">{{ $chartLaporan['judul'] }}</h2>
        <p class="muted" style="font-size:12.5px;margin-top:2px">Visualisasi data laporan untuk periode {{ strtolower($labelPeriode) }}.</p>
    </div>
    @if (empty($chartLaporan['labels']))
        <p class="muted" style="text-align:center;padding:36px 0">Belum ada data untuk ditampilkan pada grafik.</p>
    @else
        <div style="position:relative;height:280px">
            <canvas id="laporanBarChart"></canvas>
        </div>
    @endif
</section>

{{-- Tabel Data Sesuai Menu Terpilih --}}
<section class="card" style="overflow:hidden">
    <div style="padding:16px 20px;border-bottom:1px solid #E3E6EB">
        <h2 style="font-size:17px">{{ $menuList[$menuAktif] }}</h2>
    </div>

    @if ($menuAktif === 'produk')
        <div class="table-wrap">
            <table class="data-table" style="min-width:540px">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Kategori</th>
                        <th>Pesanan</th>
                        <th>Terjual</th>
                        <th>Sisa stok</th>
                        <th>Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekapProduk as $rp)
                        <tr>
                            <td>
                                <div style="font-weight:600">{{ $rp['nama_produk'] }}</div>
                                <div class="muted" style="font-size:11.5px">{{ $rp['sku'] }}</div>
                            </td>
                            <td>{{ $rp['kategori'] }}</td>
                            <td>{{ $rp['jumlah_pesanan'] }}x</td>
                            <td style="font-weight:600">{{ number_format($rp['pcs_terjual'], 0, ',', '.') }} pcs</td>
                            <td><span class="chip {{ $rp['sisa_stok'] <= 5 ? 'c-bad' : 'c-off' }}">{{ $rp['sisa_stok'] }} pcs</span></td>
                            <td style="font-weight:700;color:#0B3B37;white-space:nowrap">{{ FormatHelper::rupiah($rp['omzet']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="muted" style="text-align:center;padding:28px">Belum ada produk terjual pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif ($menuAktif === 'kategori')
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Kategori</th>
                        <th>Jumlah produk</th>
                        <th>Terjual</th>
                        <th>Omzet</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekapKategori as $rk)
                        <tr>
                            <td><span class="chip c-off">{{ $rk['kategori'] }}</span></td>
                            <td>{{ $rk['jumlah_produk'] }} produk</td>
                            <td style="font-weight:600">{{ number_format($rk['pcs_terjual'], 0, ',', '.') }} pcs</td>
                            <td style="font-weight:700;color:#0B3B37;white-space:nowrap">{{ FormatHelper::rupiah($rk['omzet']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="muted" style="text-align:center;padding:28px">Belum ada penjualan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif ($menuAktif === 'pelanggan')
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Pelanggan</th>
                        <th>Jumlah pesanan</th>
                        <th>Total belanja</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rekapPelanggan as $plg)
                        <tr>
                            <td>
                                <div style="font-weight:600">{{ $plg['nama'] }}</div>
                                <div class="muted" style="font-size:11.5px">{{ $plg['no_hp'] }}</div>
                            </td>
                            <td>{{ $plg['jumlah_pesanan'] }}x</td>
                            <td style="font-weight:700;color:#0B3B37;white-space:nowrap">{{ FormatHelper::rupiah($plg['total_belanja']) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="3" class="muted" style="text-align:center;padding:28px">Belum ada transaksi pelanggan pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif ($menuAktif === 'status')
        <div class="table-wrap">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Status pesanan</th>
                        <th>Jumlah pesanan</th>
                        <th>Total nominal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($statusMap as $stKey => [$stLbl, $stCls])
                        <tr>
                            <td><span class="chip {{ $stCls }}">{{ $stLbl }}</span></td>
                            <td style="font-weight:600">{{ $statusSummary[$stKey]['jumlah'] }} pesanan</td>
                            <td style="font-weight:700;white-space:nowrap">{{ FormatHelper::rupiah($statusSummary[$stKey]['nominal']) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <div class="table-wrap">
            <table class="data-table" style="min-width:760px">
                <thead>
                    <tr>
                        <th>ID &amp; tanggal</th>
                        <th>Pelanggan</th>
                        <th>Item</th>
                        <th>Pcs</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                        <th>Total</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pesananList as $p)
                        @php
                            [$stLbl, $stCls] = $statusMap[$p->status] ?? [$p->status, 'c-off'];
                            $byr = $p->pembayaranTerbaru;
                            $pcsPesanan = (int) $p->detail->sum('jumlah');
                        @endphp
                        <tr>
                            <td>
                                <a href="{{ route('admin.pesanan.show', $p->id_pesanan) }}" style="font-weight:700;white-space:nowrap">{{ $p->id_pesanan }}</a>
                                <div class="muted" style="font-size:11.5px">{{ FormatHelper::tanggal($p->tanggal_pesan, true) }}</div>
                            </td>
                            <td>
                                <div style="font-weight:600">{{ $p->pelanggan?->nama ?? '-' }}</div>
                                <div class="muted" style="font-size:11.5px">{{ $p->pelanggan?->no_hp ?? '-' }}</div>
                            </td>
                            <td style="font-size:12.5px;max-width:280px">
                                @foreach ($p->detail as $d)
                                    <div>{{ $d->katalog?->nama_produk ?? $d->sku }} ({{ $d->ukuran }} &times; {{ $d->jumlah }})</div>
                                @endforeach
                            </td>
                            <td style="font-weight:600;white-space:nowrap">{{ $pcsPesanan }} pcs</td>
                            <td>
                                @if (! $byr)
                                    <span class="chip c-off">Belum bayar</span>
                                @else
                                    <span class="chip {{ $byr->status_verifikasi === Pembayaran::VERIFIKASI_DITERIMA ? 'c-done' : ($byr->status_verifikasi === Pembayaran::VERIFIKASI_DITOLAK ? 'c-bad' : 'c-wait') }}">
                                        {{ ucfirst($byr->metode) }}
                                    </span>
                                @endif
                            </td>
                            <td><span class="chip {{ $stCls }}">{{ $stLbl }}</span></td>
                            <td style="font-weight:700;white-space:nowrap">{{ FormatHelper::rupiah($p->total_harga) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="muted" style="text-align:center;padding:28px">Tidak ada transaksi pada periode ini.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @endif
</section>

@if (! empty($chartLaporan['labels']))
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    new Chart(document.getElementById('laporanBarChart').getContext('2d'), {
        type: 'bar',
        data: {
            labels: @json($chartLaporan['labels']),
            datasets: [{
                label: 'Nominal (Rp)',
                data: @json($chartLaporan['values']),
                backgroundColor: '#0F766E',
                borderRadius: 6,
                maxBarThickness: 52,
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: (ctx) => 'Rp ' + new Intl.NumberFormat('id-ID').format(ctx.raw ?? 0)
                    }
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: (v) => 'Rp ' + new Intl.NumberFormat('id-ID').format(v)
                    }
                }
            }
        }
    });
</script>
@endif
@endsection
