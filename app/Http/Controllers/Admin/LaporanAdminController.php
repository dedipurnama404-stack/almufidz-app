<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Katalog;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\StokKatalog;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LaporanAdminController extends Controller
{
    public function index(Request $request): View
    {
        $data = $this->bangunDataLaporan($request);

        return view('admin.laporan.index', $data);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $data = $this->bangunDataLaporan($request);
        /** @var Collection<int, Pesanan> $pesananList */
        $pesananList = $data['pesananList'];
        $namaBerkas = 'laporan-almufidz-sablon-'.now()->format('Ymd-His').'.csv';

        return response()->streamDownload(function () use ($pesananList): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }

            // UTF-8 BOM agar Excel Windows membaca karakter & kolom dengan rapi
            fwrite($out, "\xEF\xBB\xBF");

            fputcsv($out, [
                'ID Pesanan',
                'Tanggal Pesanan',
                'ID Pelanggan',
                'Nama Pelanggan',
                'No HP',
                'Rincian Produk & Ukuran',
                'Total Pcs',
                'Metode Pembayaran',
                'Status Pembayaran',
                'Status Pesanan',
                'Total Harga (Rp)',
            ]);

            foreach ($pesananList as $pesanan) {
                $rincianItem = $pesanan->detail
                    ->map(fn (DetailPesanan $d): string => ($d->katalog?->nama_produk ?? $d->sku)." ({$d->ukuran} x {$d->jumlah})")
                    ->implode('; ');

                $totalPcs = (int) $pesanan->detail->sum('jumlah');
                $bayar = $pesanan->pembayaranTerbaru;

                fputcsv($out, [
                    $pesanan->id_pesanan,
                    $pesanan->tanggal_pesan?->format('Y-m-d H:i') ?? '-',
                    $pesanan->id_pelanggan,
                    $pesanan->pelanggan?->nama ?? '-',
                    $pesanan->pelanggan?->no_hp ?? '-',
                    $rincianItem,
                    $totalPcs,
                    $bayar ? ucfirst($bayar->metode) : '-',
                    $bayar ? ucfirst($bayar->status_verifikasi) : 'Belum bayar',
                    $pesanan->status,
                    (int) $pesanan->total_harga,
                ]);
            }

            fclose($out);
        }, $namaBerkas, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /**
     * Build comprehensive report metrics and tables for the chosen period and filters.
     *
     * @return array<string, mixed>
     */
    private function bangunDataLaporan(Request $request): array
    {
        $periode = trim((string) $request->query('periode', 'semua'));
        $dariInput = trim((string) $request->query('dari', ''));
        $sampaiInput = trim((string) $request->query('sampai', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $menu = trim((string) $request->query('menu', 'transaksi'));
        if (! in_array($menu, ['transaksi', 'produk', 'kategori', 'pelanggan', 'status'], true)) {
            $menu = 'transaksi';
        }

        [$awal, $akhir, $periodeAktif, $labelPeriode] = $this->tentukanRentangTanggal($periode, $dariInput, $sampaiInput);

        $statusTerkonfirmasi = [
            Pesanan::STATUS_DIVERIFIKASI,
            Pesanan::STATUS_DIPROSES,
            Pesanan::STATUS_SELESAI,
        ];

        $terapkanRentang = function ($query, string $kolom = 'tanggal_pesan') use ($awal, $akhir): void {
            if ($awal && $akhir) {
                $query->whereBetween($kolom, [$awal, $akhir]);
            } elseif ($awal) {
                $query->where($kolom, '>=', $awal);
            } elseif ($akhir) {
                $query->where($kolom, '<=', $akhir);
            }
        };

        // 1. Seluruh pesanan pada periode terpilih (untuk ringkasan KPI periode)
        $queryPeriode = Pesanan::query();
        $terapkanRentang($queryPeriode, 'tanggal_pesan');

        $jumlahPerStatusRaw = (clone $queryPeriode)
            ->selectRaw('status, COUNT(*) as total, COALESCE(SUM(total_harga), 0) as nominal')
            ->groupBy('status')
            ->get()
            ->keyBy('status');

        $statusSummary = [];
        foreach ([
            Pesanan::STATUS_MENUNGGU_PEMBAYARAN,
            Pesanan::STATUS_DIVERIFIKASI,
            Pesanan::STATUS_DIPROSES,
            Pesanan::STATUS_SELESAI,
            Pesanan::STATUS_DIBATALKAN,
        ] as $st) {
            $row = $jumlahPerStatusRaw->get($st);
            $statusSummary[$st] = [
                'jumlah' => (int) ($row->total ?? 0),
                'nominal' => (int) ($row->nominal ?? 0),
            ];
        }

        $totalPesananPeriode = array_sum(array_column($statusSummary, 'jumlah'));
        $jumlahPesananTerkonfirmasi = $statusSummary[Pesanan::STATUS_DIVERIFIKASI]['jumlah']
            + $statusSummary[Pesanan::STATUS_DIPROSES]['jumlah']
            + $statusSummary[Pesanan::STATUS_SELESAI]['jumlah'];

        $pendapatanTerkonfirmasi = $statusSummary[Pesanan::STATUS_DIVERIFIKASI]['nominal']
            + $statusSummary[Pesanan::STATUS_DIPROSES]['nominal']
            + $statusSummary[Pesanan::STATUS_SELESAI]['nominal'];

        $rataRataTransaksi = $jumlahPesananTerkonfirmasi > 0
            ? (int) round($pendapatanTerkonfirmasi / $jumlahPesananTerkonfirmasi)
            : 0;

        $nominalMenunggu = $statusSummary[Pesanan::STATUS_MENUNGGU_PEMBAYARAN]['nominal'];
        $nominalDibatalkan = $statusSummary[Pesanan::STATUS_DIBATALKAN]['nominal'];

        $totalPcsTerjual = (int) DetailPesanan::query()
            ->whereHas('pesanan', function ($q) use ($statusTerkonfirmasi, $terapkanRentang): void {
                $q->whereIn('status', $statusTerkonfirmasi);
                $terapkanRentang($q, 'tanggal_pesan');
            })
            ->sum('jumlah');

        // 2. Rincian Metode Pembayaran Diterima (Transfer vs Tunai)
        $queryBayarDiterima = Pembayaran::query()
            ->where('status_verifikasi', Pembayaran::VERIFIKASI_DITERIMA)
            ->whereHas('pesanan', function ($q) use ($statusTerkonfirmasi, $terapkanRentang): void {
                $q->whereIn('status', $statusTerkonfirmasi);
                $terapkanRentang($q, 'tanggal_pesan');
            });

        $metodeRaw = $queryBayarDiterima
            ->selectRaw('metode, COUNT(*) as total, COALESCE(SUM(nominal), 0) as nominal')
            ->groupBy('metode')
            ->get()
            ->keyBy('metode');

        $bayarTransfer = [
            'jumlah' => (int) ($metodeRaw->get(Pembayaran::METODE_TRANSFER)->total ?? 0),
            'nominal' => (int) ($metodeRaw->get(Pembayaran::METODE_TRANSFER)->nominal ?? 0),
        ];
        $bayarTunai = [
            'jumlah' => (int) ($metodeRaw->get(Pembayaran::METODE_TUNAI)->total ?? 0),
            'nominal' => (int) ($metodeRaw->get(Pembayaran::METODE_TUNAI)->nominal ?? 0),
        ];

        // 3. Statistik Katalog & Pelanggan Lengkap
        $totalProduk = Katalog::count();
        $produkTampil = Katalog::query()->where('status', 'tampil')->count();
        $totalStokPcs = (int) StokKatalog::query()->sum('stok');

        $totalPelanggan = Pelanggan::count();
        $pelangganAktif = Pelanggan::query()->where('status', 'aktif')->count();
        $queryPelangganBaru = Pelanggan::query();
        $terapkanRentang($queryPelangganBaru, 'created_at');
        $pelangganBaruPeriode = $queryPelangganBaru->count();

        // 4. Rekap Penjualan per Produk (dari pesanan terkonfirmasi pada periode ini)
        $detailValid = DetailPesanan::query()
            ->with('katalog:sku,nama_produk,kategori,harga,status')
            ->whereHas('pesanan', function ($q) use ($statusTerkonfirmasi, $terapkanRentang): void {
                $q->whereIn('status', $statusTerkonfirmasi);
                $terapkanRentang($q, 'tanggal_pesan');
            })
            ->get();

        $stokPerSku = StokKatalog::query()
            ->selectRaw('sku, COALESCE(SUM(stok), 0) as sisa_stok')
            ->groupBy('sku')
            ->pluck('sisa_stok', 'sku');

        $rekapProduk = $detailValid
            ->groupBy('sku')
            ->map(function ($rows, string $sku) use ($stokPerSku): array {
                $first = $rows->first();
                $katalog = $first?->katalog;

                return [
                    'sku' => $sku,
                    'nama_produk' => $katalog?->nama_produk ?? $sku,
                    'kategori' => $katalog?->kategori ?? '-',
                    'pcs_terjual' => (int) $rows->sum('jumlah'),
                    'jumlah_pesanan' => $rows->pluck('id_pesanan')->unique()->count(),
                    'omzet' => (int) $rows->sum('subtotal'),
                    'sisa_stok' => (int) ($stokPerSku[$sku] ?? 0),
                ];
            })
            ->sortByDesc('omzet')
            ->values();

        $rekapKategori = $rekapProduk
            ->groupBy('kategori')
            ->map(fn ($items, string $kategori): array => [
                'kategori' => $kategori,
                'jumlah_produk' => $items->count(),
                'pcs_terjual' => (int) $items->sum('pcs_terjual'),
                'omzet' => (int) $items->sum('omzet'),
            ])
            ->sortByDesc('omzet')
            ->values();

        // 5. Rekap Pelanggan Teratas pada Periode Terpilih
        $pesananValidPelanggan = (clone $queryPeriode)
            ->with('pelanggan:id_pelanggan,nama,no_hp,email')
            ->whereIn('status', $statusTerkonfirmasi)
            ->get();

        $rekapPelanggan = $pesananValidPelanggan
            ->groupBy('id_pelanggan')
            ->map(function ($orders, string $idPlg): array {
                $plg = $orders->first()?->pelanggan;

                return [
                    'id_pelanggan' => $idPlg,
                    'nama' => $plg?->nama ?? $idPlg,
                    'no_hp' => $plg?->no_hp ?? '-',
                    'jumlah_pesanan' => $orders->count(),
                    'total_belanja' => (int) $orders->sum('total_harga'),
                ];
            })
            ->sortByDesc('total_belanja')
            ->take(10)
            ->values();

        // 6. Tabel Rincian Transaksi Pesanan (mengikuti filter status opsional juga)
        $queryTabel = (clone $queryPeriode)
            ->with(['pelanggan:id_pelanggan,nama,no_hp', 'detail.katalog:sku,nama_produk', 'pembayaranTerbaru'])
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id_pesanan');

        if ($statusFilter !== '') {
            $queryTabel->where('status', $statusFilter);
        }

        $pesananList = $queryTabel->get();

        $chartLaporan = $this->bangunChartLaporan($menu, $statusSummary, $rekapProduk, $rekapKategori, $rekapPelanggan);

        return [
            'menuAktif' => $menu,
            'periodeAktif' => $periodeAktif,
            'labelPeriode' => $labelPeriode,
            'dariInput' => $awal ? $awal->format('Y-m-d') : '',
            'sampaiInput' => $akhir ? $akhir->format('Y-m-d') : '',
            'statusFilter' => $statusFilter,
            'statusSummary' => $statusSummary,
            'totalPesananPeriode' => $totalPesananPeriode,
            'jumlahPesananTerkonfirmasi' => $jumlahPesananTerkonfirmasi,
            'pendapatanTerkonfirmasi' => $pendapatanTerkonfirmasi,
            'rataRataTransaksi' => $rataRataTransaksi,
            'nominalMenunggu' => $nominalMenunggu,
            'nominalDibatalkan' => $nominalDibatalkan,
            'totalPcsTerjual' => $totalPcsTerjual,
            'bayarTransfer' => $bayarTransfer,
            'bayarTunai' => $bayarTunai,
            'totalProduk' => $totalProduk,
            'produkTampil' => $produkTampil,
            'totalStokPcs' => $totalStokPcs,
            'totalPelanggan' => $totalPelanggan,
            'pelangganAktif' => $pelangganAktif,
            'pelangganBaruPeriode' => $pelangganBaruPeriode,
            'rekapProduk' => $rekapProduk,
            'rekapKategori' => $rekapKategori,
            'rekapPelanggan' => $rekapPelanggan,
            'pesananList' => $pesananList,
            'chartLaporan' => $chartLaporan,
        ];
    }

    /**
     * Build main bar chart data tailored to the selected report menu.
     *
     * @param  array<string, array{jumlah: int, nominal: int}>  $statusSummary
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $rekapProduk
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $rekapKategori
     * @param  \Illuminate\Support\Collection<int, array<string, mixed>>  $rekapPelanggan
     * @return array{judul: string, labels: array<int, string>, values: array<int, int>}
     */
    private function bangunChartLaporan(
        string $menu,
        array $statusSummary,
        $rekapProduk,
        $rekapKategori,
        $rekapPelanggan
    ): array {
        if ($menu === 'produk') {
            $top = $rekapProduk->take(8);

            return [
                'judul' => 'Grafik Omzet per Produk (Teratas)',
                'labels' => $top->pluck('nama_produk')->values()->all(),
                'values' => $top->pluck('omzet')->map(fn ($v): int => (int) $v)->values()->all(),
            ];
        }

        if ($menu === 'kategori') {
            return [
                'judul' => 'Grafik Omzet per Kategori',
                'labels' => $rekapKategori->pluck('kategori')->values()->all(),
                'values' => $rekapKategori->pluck('omzet')->map(fn ($v): int => (int) $v)->values()->all(),
            ];
        }

        if ($menu === 'pelanggan') {
            $top = $rekapPelanggan->take(8);

            return [
                'judul' => 'Grafik Total Belanja Pelanggan Teratas',
                'labels' => $top->pluck('nama')->values()->all(),
                'values' => $top->pluck('total_belanja')->map(fn ($v): int => (int) $v)->values()->all(),
            ];
        }

        $statusLabels = [
            Pesanan::STATUS_MENUNGGU_PEMBAYARAN => 'Menunggu Bayar',
            Pesanan::STATUS_DIVERIFIKASI => 'Diverifikasi',
            Pesanan::STATUS_DIPROSES => 'Diproses',
            Pesanan::STATUS_SELESAI => 'Selesai',
            Pesanan::STATUS_DIBATALKAN => 'Dibatalkan',
        ];

        $labels = [];
        $values = [];
        foreach ($statusLabels as $key => $label) {
            $labels[] = $label;
            $values[] = (int) ($statusSummary[$key]['nominal'] ?? 0);
        }

        return [
            'judul' => 'Grafik Nominal Pesanan per Status',
            'labels' => $labels,
            'values' => $values,
        ];
    }

    /**
     * Resolve start and end Carbon timestamps from preset or custom date inputs.
     *
     * @return array{0: ?Carbon, 1: ?Carbon, 2: string, 3: string}
     */
    private function tentukanRentangTanggal(string $periode, string $dariInput, string $sampaiInput): array
    {
        if ($periode === 'kustom' || ($dariInput !== '' || $sampaiInput !== '')) {
            $awal = $dariInput !== '' ? Carbon::parse($dariInput)->startOfDay() : null;
            $akhir = $sampaiInput !== '' ? Carbon::parse($sampaiInput)->endOfDay() : null;

            if ($awal && $akhir && $awal->gt($akhir)) {
                [$awal, $akhir] = [$akhir->copy()->startOfDay(), $awal->copy()->endOfDay()];
            }

            $label = 'Periode kustom';
            if ($awal && $akhir) {
                $label = $awal->format('d M Y').' – '.$akhir->format('d M Y');
            } elseif ($awal) {
                $label = 'Sejak '.$awal->format('d M Y');
            } elseif ($akhir) {
                $label = 'Sampai '.$akhir->format('d M Y');
            }

            return [$awal, $akhir, 'kustom', $label];
        }

        return match ($periode) {
            'hari_ini' => [now()->startOfDay(), now()->endOfDay(), 'hari_ini', 'Hari ini ('.now()->format('d M Y').')'],
            '7_hari' => [now()->subDays(6)->startOfDay(), now()->endOfDay(), '7_hari', '7 hari terakhir'],
            'bulan_ini' => [now()->startOfMonth(), now()->endOfMonth(), 'bulan_ini', 'Bulan ini ('.now()->translatedFormat('F Y').')'],
            'tahun_ini' => [now()->startOfYear(), now()->endOfYear(), 'tahun_ini', 'Tahun ini ('.now()->format('Y').')'],
            default => [null, null, 'semua', 'Semua waktu'],
        };
    }
}
