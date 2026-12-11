<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Katalog;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\StokKatalog;
use Illuminate\View\View;

class DashboardAdminController extends Controller
{
    public function index(): View
    {
        $statusTerkonfirmasi = [
            Pesanan::STATUS_DIVERIFIKASI,
            Pesanan::STATUS_DIPROSES,
            Pesanan::STATUS_SELESAI,
        ];

        $awalBulanIni = now()->startOfMonth();
        $akhirBulanIni = now()->endOfMonth();

        // 1. Ringkasan Pendapatan & Pakaian Terjual
        $totalPendapatan = (int) Pesanan::query()
            ->whereIn('status', $statusTerkonfirmasi)
            ->sum('total_harga');

        $pendapatanBulanIni = (int) Pesanan::query()
            ->whereIn('status', $statusTerkonfirmasi)
            ->whereBetween('tanggal_pesan', [$awalBulanIni, $akhirBulanIni])
            ->sum('total_harga');

        $totalPcsTerjual = (int) DetailPesanan::query()
            ->whereHas('pesanan', fn ($q) => $q->whereIn('status', $statusTerkonfirmasi))
            ->sum('jumlah');

        // 2. Ringkasan Pesanan per Status
        $jumlahPerStatusRaw = Pesanan::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $statusCounts = [
            Pesanan::STATUS_MENUNGGU_PEMBAYARAN => (int) ($jumlahPerStatusRaw[Pesanan::STATUS_MENUNGGU_PEMBAYARAN] ?? 0),
            Pesanan::STATUS_DIVERIFIKASI => (int) ($jumlahPerStatusRaw[Pesanan::STATUS_DIVERIFIKASI] ?? 0),
            Pesanan::STATUS_DIPROSES => (int) ($jumlahPerStatusRaw[Pesanan::STATUS_DIPROSES] ?? 0),
            Pesanan::STATUS_SELESAI => (int) ($jumlahPerStatusRaw[Pesanan::STATUS_SELESAI] ?? 0),
            Pesanan::STATUS_DIBATALKAN => (int) ($jumlahPerStatusRaw[Pesanan::STATUS_DIBATALKAN] ?? 0),
        ];
        $totalPesanan = array_sum($statusCounts);

        $menungguVerifikasiBayar = Pesanan::query()
            ->where('status', Pesanan::STATUS_MENUNGGU_PEMBAYARAN)
            ->whereHas('pembayaranTerbaru', fn ($q) => $q->where('status_verifikasi', Pembayaran::VERIFIKASI_MENUNGGU))
            ->count();

        // 3. Ringkasan Produk & Stok
        $totalProduk = Katalog::count();
        $produkTampil = Katalog::query()->where('status', 'tampil')->count();
        $produkSembunyi = max(0, $totalProduk - $produkTampil);
        $totalStokPcs = (int) StokKatalog::query()->sum('stok');

        $stokMenipis = StokKatalog::query()
            ->with('katalog:sku,nama_produk,kategori,status')
            ->whereHas('katalog', fn ($q) => $q->where('status', 'tampil'))
            ->where('stok', '<=', 5)
            ->orderBy('stok')
            ->orderBy('sku')
            ->limit(8)
            ->get();

        // 4. Ringkasan Pelanggan
        $totalPelanggan = Pelanggan::count();
        $pelangganAktif = Pelanggan::query()->where('status', 'aktif')->count();
        $pelangganNonaktif = max(0, $totalPelanggan - $pelangganAktif);

        // 5. Pesanan Terbaru
        $pesananTerbaru = Pesanan::query()
            ->with(['pelanggan:id_pelanggan,nama,no_hp', 'detail.katalog:sku,nama_produk', 'pembayaranTerbaru'])
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id_pesanan')
            ->limit(6)
            ->get();

        // 6. Data Diagram Batang (Mingguan: 7 hari terakhir, Bulanan: 6 bulan terakhir)
        $chartMingguan = $this->buildWeeklyChartData($statusTerkonfirmasi);
        $chartBulanan = $this->buildMonthlyChartData($statusTerkonfirmasi);

        return view('admin.dashboard', [
            'totalPendapatan' => $totalPendapatan,
            'pendapatanBulanIni' => $pendapatanBulanIni,
            'totalPcsTerjual' => $totalPcsTerjual,
            'totalPesanan' => $totalPesanan,
            'statusCounts' => $statusCounts,
            'menungguVerifikasiBayar' => $menungguVerifikasiBayar,
            'totalProduk' => $totalProduk,
            'produkTampil' => $produkTampil,
            'produkSembunyi' => $produkSembunyi,
            'totalStokPcs' => $totalStokPcs,
            'stokMenipis' => $stokMenipis,
            'totalPelanggan' => $totalPelanggan,
            'pelangganAktif' => $pelangganAktif,
            'pelangganNonaktif' => $pelangganNonaktif,
            'pesananTerbaru' => $pesananTerbaru,
            'chartMingguan' => $chartMingguan,
            'chartBulanan' => $chartBulanan,
        ]);
    }

    /**
     * @param  array<int, string>  $statusTerkonfirmasi
     * @return array{labels: array<int, string>, pendapatan: array<int, int>, pesanan: array<int, int>}
     */
    private function buildWeeklyChartData(array $statusTerkonfirmasi): array
    {
        $start = now()->subDays(6)->startOfDay();
        $end = now()->endOfDay();

        $rows = Pesanan::query()
            ->whereIn('status', $statusTerkonfirmasi)
            ->whereBetween('tanggal_pesan', [$start, $end])
            ->get(['tanggal_pesan', 'total_harga'])
            ->groupBy(fn (Pesanan $p): string => $p->tanggal_pesan?->format('Y-m-d') ?? '');

        $labels = [];
        $pendapatan = [];
        $pesanan = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $key = $date->format('Y-m-d');
            $group = $rows->get($key, collect());

            $labels[] = $date->translatedFormat('d M');
            $pendapatan[] = (int) $group->sum('total_harga');
            $pesanan[] = $group->count();
        }

        return compact('labels', 'pendapatan', 'pesanan');
    }

    /**
     * @param  array<int, string>  $statusTerkonfirmasi
     * @return array{labels: array<int, string>, pendapatan: array<int, int>, pesanan: array<int, int>}
     */
    private function buildMonthlyChartData(array $statusTerkonfirmasi): array
    {
        $start = now()->subMonths(5)->startOfMonth();
        $end = now()->endOfMonth();

        $rows = Pesanan::query()
            ->whereIn('status', $statusTerkonfirmasi)
            ->whereBetween('tanggal_pesan', [$start, $end])
            ->get(['tanggal_pesan', 'total_harga'])
            ->groupBy(fn (Pesanan $p): string => $p->tanggal_pesan?->format('Y-m') ?? '');

        $labels = [];
        $pendapatan = [];
        $pesanan = [];

        for ($i = 5; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $key = $date->format('Y-m');
            $group = $rows->get($key, collect());

            $labels[] = $date->translatedFormat('M Y');
            $pendapatan[] = (int) $group->sum('total_harga');
            $pesanan[] = $group->count();
        }

        return compact('labels', 'pendapatan', 'pesanan');
    }
}
