@extends('layouts.admin')

@section('title', 'Dashboard')

@section('content')
@php
    use App\Models\Pembayaran;
    use App\Models\Pesanan;
    use App\Support\FormatHelper;

    $statusMap = [
        Pesanan::STATUS_MENUNGGU_PEMBAYARAN => ['Menunggu pembayaran', 'c-wait', '#D97706'],
        Pesanan::STATUS_DIVERIFIKASI        => ['Diverifikasi', 'c-ok', '#2563EB'],
        Pesanan::STATUS_DIPROSES            => ['Diproses', 'c-prog', '#7C3AED'],
        Pesanan::STATUS_SELESAI             => ['Selesai', 'c-done', '#0F766E'],
        Pesanan::STATUS_DIBATALKAN          => ['Dibatalkan', 'c-off', '#9CA3AF'],
    ];

    $pesananAktifDikerjakan = $statusCounts[Pesanan::STATUS_DIVERIFIKASI] + $statusCounts[Pesanan::STATUS_DIPROSES];
@endphp

<div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px">
    <div>
        <h1 style="font-size:28px">Dashboard</h1>
        <p class="muted" style="margin-top:4px;font-size:14px">Ringkasan operasional pesanan, katalog stok, dan pelanggan Almufidz Sablon.</p>
    </div>
    <div style="display:flex;flex-wrap:wrap;gap:10px">
        <a class="btn btn-s" href="{{ route('admin.laporan.index') }}">Lihat laporan lengkap →</a>
    </div>
</div>

{{-- Kartu KPI Ringkasan Utama --}}
<div class="kpi-grid">
    <div class="card kpi-card">
        <div class="kpi-label">Pendapatan terkonfirmasi</div>
        <div class="kpi-value" style="color:#0B3B37">{{ FormatHelper::rupiah($totalPendapatan) }}</div>
        <div class="kpi-sub">
            Bulan ini: <strong>{{ FormatHelper::rupiah($pendapatanBulanIni) }}</strong> · {{ number_format($totalPcsTerjual, 0, ',', '.') }} pcs terjual
        </div>
    </div>

    <a href="{{ route('admin.pesanan.index') }}" class="card kpi-card kpi-link">
        <div class="kpi-label">Jumlah pesanan</div>
        <div class="kpi-value">{{ number_format($totalPesanan, 0, ',', '.') }}</div>
        <div class="kpi-sub">
            <strong>{{ $statusCounts[Pesanan::STATUS_SELESAI] }}</strong> selesai ·
            <strong>{{ $pesananAktifDikerjakan }}</strong> dikerjakan ·
            <strong>{{ $statusCounts[Pesanan::STATUS_MENUNGGU_PEMBAYARAN] }}</strong> menunggu
        </div>
    </a>

    <a href="{{ route('admin.katalog.index') }}" class="card kpi-card kpi-link">
        <div class="kpi-label">Jumlah produk katalog</div>
        <div class="kpi-value">{{ number_format($totalProduk, 0, ',', '.') }}</div>
        <div class="kpi-sub">
            <strong>{{ $produkTampil }}</strong> tampil ·
            <strong>{{ $produkSembunyi }}</strong> sembunyi ·
            total <strong>{{ number_format($totalStokPcs, 0, ',', '.') }}</strong> pcs stok
        </div>
    </a>

    <a href="{{ route('admin.pelanggan.index') }}" class="card kpi-card kpi-link">
        <div class="kpi-label">Jumlah pelanggan</div>
        <div class="kpi-value">{{ number_format($totalPelanggan, 0, ',', '.') }}</div>
        <div class="kpi-sub">
            <strong>{{ $pelangganAktif }}</strong> akun aktif ·
            <strong>{{ $pelangganNonaktif }}</strong> nonaktif
        </div>
    </a>
</div>

    {{-- Kartu Tindakan Cepat Operasional --}}
<div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:14px">
    <a
        href="{{ route('admin.pesanan.index', ['pembayaran' => 'menunggu']) }}"
        class="card"
        style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;text-decoration:none;border-color:{{ $menungguVerifikasiBayar > 0 ? '#F3E2A9' : '#E3E6EB' }};background:{{ $menungguVerifikasiBayar > 0 ? '#FFFBEB' : '#FFFFFF' }}"
    >
        <div>
            <div style="font-size:12.5px;font-weight:600;color:{{ $menungguVerifikasiBayar > 0 ? '#92400E' : '#4B5563' }}">Menunggu verifikasi bukti bayar</div>
            <div style="font-size:22px;font-weight:700;color:#111827;margin-top:2px">{{ $menungguVerifikasiBayar }} pesanan</div>
        </div>
        <span class="chip {{ $menungguVerifikasiBayar > 0 ? 'c-wait' : 'c-off' }}">Periksa →</span>
    </a>

    <a
        href="{{ route('admin.pesanan.index', ['status' => Pesanan::STATUS_DIVERIFIKASI]) }}"
        class="card"
        style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;text-decoration:none"
    >
        <div>
            <div style="font-size:12.5px;font-weight:600;color:#4B5563">Siap diproses sablon (Diverifikasi)</div>
            <div style="font-size:22px;font-weight:700;color:#111827;margin-top:2px">{{ $statusCounts[Pesanan::STATUS_DIVERIFIKASI] }} pesanan</div>
        </div>
        <span class="chip c-ok">Lihat →</span>
    </a>

    <a
        href="{{ route('admin.pesanan.index', ['status' => Pesanan::STATUS_DIPROSES]) }}"
        class="card"
        style="padding:16px 18px;display:flex;align-items:center;justify-content:space-between;gap:12px;text-decoration:none"
    >
        <div>
            <div style="font-size:12.5px;font-weight:600;color:#4B5563">Sedang disablon (Diproses)</div>
            <div style="font-size:22px;font-weight:700;color:#111827;margin-top:2px">{{ $statusCounts[Pesanan::STATUS_DIPROSES] }} pesanan</div>
        </div>
        <span class="chip c-prog">Selesaikan →</span>
    </a>
</div>

<section class="card" style="padding:20px">
    <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;margin-bottom:16px">
        <div>
            <h2 style="font-size:17px">Ringkasan pendapatan terkonfirmasi</h2>
            <p id="chartSubtitle" class="muted" style="font-size:12.5px;margin-top:2px">Data 7 hari terakhir</p>
        </div>
        <div style="display:flex;gap:6px">
            <button type="button" id="btnMingguan" class="btn btn-p btn-sm" onclick="setDashboardChart('mingguan')">Mingguan</button>
            <button type="button" id="btnBulanan" class="btn btn-s btn-sm" onclick="setDashboardChart('bulanan')">Bulanan</button>
        </div>
    </div>
    <div style="position:relative;height:280px">
        <canvas id="dashboardBarChart"></canvas>
    </div>
</section>

<div class="dashboard-split">
    {{-- Pesanan Terbaru --}}
    <section class="card" style="overflow:hidden">
        <div style="padding:16px 20px;border-bottom:1px solid #E3E6EB;display:flex;align-items:center;justify-content:space-between;gap:12px">
            <h2 style="font-size:17px">Pesanan terbaru</h2>
            <a href="{{ route('admin.pesanan.index') }}" style="font-size:13px;font-weight:600">Semua pesanan →</a>
        </div>
        <div class="table-wrap">
            <table class="data-table" style="min-width:560px">
                <thead>
                    <tr>
                        <th>ID pesanan</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Pembayaran</th>
                        <th>Status</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pesananTerbaru as $p)
                        @php
                            [$stLbl, $stCls] = $statusMap[$p->status] ?? [$p->status, 'c-off'];
                            $byr = $p->pembayaranTerbaru;
                        @endphp
                        <tr>
                            <td>
                                <div style="font-weight:600;white-space:nowrap">{{ $p->id_pesanan }}</div>
                                <div class="muted" style="font-size:11.5px">{{ FormatHelper::tanggal($p->tanggal_pesan) }}</div>
                            </td>
                            <td>
                                <div style="font-weight:600">{{ $p->pelanggan?->nama ?? '-' }}</div>
                                <div class="muted" style="font-size:11.5px">{{ $p->pelanggan?->no_hp ?? '-' }}</div>
                            </td>
                            <td style="font-weight:600;white-space:nowrap">{{ FormatHelper::rupiah($p->total_harga) }}</td>
                            <td>
                                @if (! $byr)
                                    <span class="chip c-off">Belum bayar</span>
                                @elseif ($byr->status_verifikasi === Pembayaran::VERIFIKASI_MENUNGGU)
                                    <span class="chip c-wait">Menunggu</span>
                                @elseif ($byr->status_verifikasi === Pembayaran::VERIFIKASI_DITERIMA)
                                    <span class="chip c-done">Diterima</span>
                                @else
                                    <span class="chip c-bad">Ditolak</span>
                                @endif
                            </td>
                            <td><span class="chip {{ $stCls }}">{{ $stLbl }}</span></td>
                            <td style="text-align:right">
                                <a href="{{ route('admin.pesanan.show', $p->id_pesanan) }}" class="btn btn-s btn-sm">Lihat</a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="muted" style="text-align:center;padding:28px">Belum ada pesanan.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    {{-- Kolom Kanan: Distribusi Status & Peringatan Stok --}}
    <div style="display:flex;flex-direction:column;gap:18px">
        <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:14px">
            <h2 style="font-size:17px">Ringkasan status pesanan</h2>
            @foreach ($statusMap as $stKey => [$stLabel, $stChip, $barColor])
                @php
                    $jml = $statusCounts[$stKey] ?? 0;
                    $persen = $totalPesanan > 0 ? round(($jml / $totalPesanan) * 100) : 0;
                @endphp
                <div style="display:flex;flex-direction:column;gap:5px">
                    <div style="display:flex;justify-content:space-between;font-size:13px">
                        <span>{{ $stLabel }}</span>
                        <strong>{{ $jml }} ({{ $persen }}%)</strong>
                    </div>
                    <div style="height:7px;background:#EEF0F3;border-radius:999px;overflow:hidden">
                        <div style="height:100%;width:{{ $persen }}%;background:{{ $barColor }};border-radius:999px"></div>
                    </div>
                </div>
            @endforeach
        </section>

        <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:12px">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:8px">
                <h2 style="font-size:17px">Stok menipis / habis (&le; 5)</h2>
                <a href="{{ route('admin.katalog.index') }}" style="font-size:12.5px;font-weight:600">Kelola stok →</a>
            </div>

            @if ($stokMenipis->isEmpty())
                <p class="muted" style="font-size:13px">Seluruh ukuran produk aktif memiliki stok di atas 5 pcs.</p>
            @else
                <div style="display:flex;flex-direction:column;gap:8px">
                    @foreach ($stokMenipis as $st)
                        <div style="display:flex;align-items:center;justify-content:space-between;gap:10px;padding:8px 10px;border-radius:8px;background:#F8F9FB;border:1px solid #EEF0F3;font-size:13px">
                            <div style="min-width:0">
                                <div style="font-weight:600;white-space:nowrap;overflow:hidden;text-overflow:ellipsis">
                                    {{ $st->katalog?->nama_produk ?? $st->sku }}
                                </div>
                                <div class="muted" style="font-size:11.5px">{{ $st->sku }} · Ukuran {{ $st->ukuran }}</div>
                            </div>
                            <span class="chip {{ $st->stok <= 0 ? 'c-bad' : 'c-wait' }}">
                                {{ $st->stok <= 0 ? 'Habis (0)' : 'Sisa ' . $st->stok }}
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    const dashboardChartDatasets = {
        mingguan: @json($chartMingguan),
        bulanan: @json($chartBulanan),
    };

    const ctxDashboard = document.getElementById('dashboardBarChart').getContext('2d');
    const dashboardBarChart = new Chart(ctxDashboard, {
        type: 'bar',
        data: {
            labels: dashboardChartDatasets.mingguan.labels,
            datasets: [{
                label: 'Pendapatan (Rp)',
                data: dashboardChartDatasets.mingguan.pendapatan,
                backgroundColor: '#0F766E',
                borderRadius: 6,
                maxBarThickness: 48,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function (ctx) {
                            const periode = document.getElementById('btnBulanan').classList.contains('btn-p') ? 'bulanan' : 'mingguan';
                            const jml = dashboardChartDatasets[periode].pesanan[ctx.dataIndex] ?? 0;
                            const rp = new Intl.NumberFormat('id-ID').format(ctx.raw ?? 0);
                            return `Rp ${rp} (${jml} pesanan)`;
                        }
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

    function setDashboardChart(periode) {
        const data = dashboardChartDatasets[periode];
        dashboardBarChart.data.labels = data.labels;
        dashboardBarChart.data.datasets[0].data = data.pendapatan;
        dashboardBarChart.update();

        const isMingguan = periode === 'mingguan';
        document.getElementById('btnMingguan').className = 'btn btn-sm ' + (isMingguan ? 'btn-p' : 'btn-s');
        document.getElementById('btnBulanan').className = 'btn btn-sm ' + (!isMingguan ? 'btn-p' : 'btn-s');
        document.getElementById('chartSubtitle').textContent = isMingguan ? 'Data 7 hari terakhir' : 'Data 6 bulan terakhir';
    }
</script>
@endsection
