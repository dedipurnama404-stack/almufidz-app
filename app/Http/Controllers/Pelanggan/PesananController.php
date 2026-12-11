<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Katalog;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\StokKatalog;
use App\Support\KodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananController extends Controller
{
    public function index(): View
    {
        $pelanggan = Auth::guard('pelanggan')->user();

        $pesananList = Pesanan::query()
            ->where('id_pelanggan', $pelanggan->id_pelanggan)
            ->with(['detail.katalog', 'pembayaran'])
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id_pesanan')
            ->get();

        return view('pelanggan.pesanan-saya', [
            'pesananList' => $pesananList,
        ]);
    }

    public function create(Request $request): View
    {
        $produkList = Katalog::query()
            ->tampil()
            ->with('stok')
            ->orderBy('nama_produk')
            ->get();

        $skuAwal = (string) $request->query('sku', '');
        if ($skuAwal === '' || ! $produkList->contains('sku', $skuAwal)) {
            $skuAwal = (string) ($produkList->first()?->sku ?? '');
        }

        $ukuranList = config('toko.ukuran', ['S', 'M', 'L', 'XL', 'XXL']);

        $katalogJson = $produkList->map(function (Katalog $p) {
            return [
                'sku' => $p->sku,
                'nama_produk' => $p->nama_produk,
                'kategori' => $p->kategori,
                'bahan' => $p->bahan,
                'warna' => $p->warna,
                'harga' => (int) $p->harga,
                'stok' => $p->stokPerUkuran(),
            ];
        })->values();

        return view('pelanggan.buat-pesanan', [
            'produkList' => $produkList,
            'katalogJson' => $katalogJson,
            'skuAwal' => $skuAwal,
            'ukuranList' => $ukuranList,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxDesainKb = (int) config('toko.upload.desain_max_kb', 10240);

        $validated = $request->validate([
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string', 'max:20'],
            'items.*.jumlah' => ['required', 'array'],
            'items.*.jumlah.*' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'file_desain' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:'.$maxDesainKb],
            'catatan' => ['nullable', 'string', 'max:2000'],
        ], [
            'items.required' => 'Minimal pilih satu produk untuk dipesan.',
            'file_desain.mimes' => 'File desain harus berformat PNG, JPG, atau PDF.',
            'file_desain.max' => 'Ukuran file desain melebihi batas maksimal (10 MB).',
        ]);

        // Gabungkan jumlah per (sku, ukuran) sesuai ukuran yang didaftarkan produk
        $agregat = [];
        foreach ($validated['items'] as $row) {
            $sku = trim($row['sku']);
            foreach ($row['jumlah'] as $ukuranKey => $rawQty) {
                $ukuran = strtoupper(trim((string) $ukuranKey));
                $qty = (int) ($rawQty ?? 0);
                if ($ukuran !== '' && $qty > 0) {
                    $agregat[$sku][$ukuran] = ($agregat[$sku][$ukuran] ?? 0) + $qty;
                }
            }
        }

        if ($agregat === []) {
            throw ValidationException::withMessages([
                'items' => 'Isi minimal satu jumlah ukuran lebih dari 0.',
            ]);
        }

        $katalogMap = Katalog::query()
            ->tampil()
            ->whereIn('sku', array_keys($agregat))
            ->get()
            ->keyBy('sku');

        $detailRows = [];
        $totalHarga = 0;

        foreach ($agregat as $sku => $ukuranQtyMap) {
            $produk = $katalogMap->get($sku);
            if (! $produk) {
                throw ValidationException::withMessages([
                    'items' => "Produk dengan SKU {$sku} tidak tersedia di katalog.",
                ]);
            }

            $stokMap = StokKatalog::query()
                ->where('sku', $sku)
                ->pluck('stok', 'ukuran');

            foreach ($ukuranQtyMap as $ukuran => $qty) {
                $stokTersedia = (int) ($stokMap[$ukuran] ?? 0);
                if ($stokTersedia <= 0) {
                    throw ValidationException::withMessages([
                        'items' => "{$produk->nama_produk} ukuran {$ukuran} sedang habis (stok 0).",
                    ]);
                }
                if ($qty > $stokTersedia) {
                    throw ValidationException::withMessages([
                        'items' => "Jumlah {$produk->nama_produk} ukuran {$ukuran} ({$qty}) melebihi stok tersedia ({$stokTersedia}).",
                    ]);
                }

                $subtotal = $qty * (int) $produk->harga;
                $totalHarga += $subtotal;

                $detailRows[] = [
                    'sku' => $sku,
                    'ukuran' => $ukuran,
                    'jumlah' => $qty,
                    'harga_satuan' => (int) $produk->harga,
                    'subtotal' => $subtotal,
                ];
            }
        }

        $pelanggan = Auth::guard('pelanggan')->user();

        $pesanan = DB::transaction(function () use ($request, $validated, $pelanggan, $totalHarga, $detailRows) {
            $waktu = now();
            $idPesanan = KodeGenerator::nextPesananId($waktu);

            $pathDesain = null;
            if ($request->hasFile('file_desain')) {
                $file = $request->file('file_desain');
                $ext = strtolower($file->getClientOriginalExtension() ?: 'bin');
                $pathDesain = $file->storeAs('desain', $idPesanan.'_'.time().'.'.$ext, 'local');
            }

            $pesanan = Pesanan::create([
                'id_pesanan' => $idPesanan,
                'id_pelanggan' => $pelanggan->id_pelanggan,
                'id_admin' => null,
                'tanggal_pesan' => $waktu,
                'file_desain' => $pathDesain,
                'catatan' => isset($validated['catatan']) && trim((string) $validated['catatan']) !== ''
                    ? trim((string) $validated['catatan'])
                    : null,
                'total_harga' => $totalHarga,
                'status' => Pesanan::STATUS_MENUNGGU_PEMBAYARAN,
                'catatan_pembatalan' => null,
            ]);

            foreach ($detailRows as $row) {
                DetailPesanan::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'sku' => $row['sku'],
                    'ukuran' => $row['ukuran'],
                    'jumlah' => $row['jumlah'],
                    'harga_satuan' => $row['harga_satuan'],
                    'subtotal' => $row['subtotal'],
                ]);
            }

            return $pesanan;
        });

        return redirect()
            ->route('pelanggan.pesanan.index')
            ->with('success', "Pesanan {$pesanan->id_pesanan} berhasil dibuat. Silakan transfer dan unggah bukti bayar.");
    }

    public function uploadBukti(Request $request, string $id_pesanan): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $pesanan = Pesanan::with('pembayaran')->findOrFail($id_pesanan);

        abort_unless($pesanan->id_pelanggan === $pelanggan->id_pelanggan, 403);

        if ($pesanan->status !== Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
            return back()->withErrors([
                'bukti_bayar' => 'Pesanan ini tidak lagi menerima unggahan bukti pembayaran.',
            ]);
        }

        $terbaru = $pesanan->pembayaran->first();
        if ($terbaru && $terbaru->status_verifikasi === Pembayaran::VERIFIKASI_MENUNGGU) {
            return back()->withErrors([
                'bukti_bayar' => 'Bukti pembayaran sebelumnya masih menunggu verifikasi admin.',
            ]);
        }

        $maxBuktiKb = (int) config('toko.upload.bukti_max_kb', 10240);

        $request->validate([
            'bukti_bayar' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf', 'max:'.$maxBuktiKb],
        ], [
            'bukti_bayar.required' => 'Pilih file bukti pembayaran terlebih dahulu.',
            'bukti_bayar.mimes' => 'Bukti bayar harus berformat JPG, PNG, atau PDF.',
            'bukti_bayar.max' => 'Ukuran bukti bayar melebihi batas maksimal (10 MB).',
        ]);

        $urutan = $pesanan->pembayaran->count() + 1;
        $file = $request->file('bukti_bayar');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
        $pathBukti = $file->storeAs('bukti_bayar', $pesanan->id_pesanan.'_r'.$urutan.'_'.time().'.'.$ext, 'local');

        Pembayaran::create([
            'id_pesanan' => $pesanan->id_pesanan,
            'id_admin' => null,
            'nominal' => (int) $pesanan->total_harga,
            'metode' => Pembayaran::METODE_TRANSFER,
            'bukti_bayar' => $pathBukti,
            'status_verifikasi' => Pembayaran::VERIFIKASI_MENUNGGU,
            'catatan_admin' => null,
            'tanggal_bayar' => now(),
        ]);

        return redirect()
            ->route('pelanggan.pesanan.index')
            ->with('success', "Bukti pembayaran #{$urutan} untuk pesanan {$pesanan->id_pesanan} berhasil dikirim dan menunggu verifikasi admin.");
    }

    public function batalkan(string $id_pesanan): RedirectResponse
    {
        $pelanggan = Auth::guard('pelanggan')->user();
        $pesanan = Pesanan::findOrFail($id_pesanan);

        abort_unless($pesanan->id_pelanggan === $pelanggan->id_pelanggan, 403);

        if (! $pesanan->bisaDibatalkanPelanggan()) {
            return back()->withErrors([
                'pembatalan' => 'Pesanan tidak dapat dibatalkan karena pembayaran sudah dikonfirmasi atau pesanan telah diproses.',
            ]);
        }

        $pesanan->status = Pesanan::STATUS_DIBATALKAN;
        $pesanan->catatan_pembatalan = 'Dibatalkan oleh pelanggan sebelum konfirmasi pembayaran.';
        $pesanan->save();

        return redirect()
            ->route('pelanggan.pesanan.index')
            ->with('success', "Pesanan {$pesanan->id_pesanan} berhasil dibatalkan.");
    }
}
