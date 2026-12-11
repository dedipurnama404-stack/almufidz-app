<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DetailPesanan;
use App\Models\Katalog;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\StokKatalog;
use App\Support\FormatHelper;
use App\Support\KodeGenerator;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class PesananAdminController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $statusFilter = trim((string) $request->query('status', ''));
        $pembayaranFilter = trim((string) $request->query('pembayaran', ''));

        $query = Pesanan::query()
            ->with(['pelanggan', 'detail.katalog', 'pembayaranTerbaru', 'pembayaran'])
            ->orderByDesc('tanggal_pesan')
            ->orderByDesc('id_pesanan');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('id_pesanan', 'like', "%{$cari}%")
                    ->orWhereHas('pelanggan', function ($qPlg) use ($cari) {
                        $qPlg->where('nama', 'like', "%{$cari}%")
                            ->orWhere('no_hp', 'like', "%{$cari}%");
                    });
            });
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($pembayaranFilter === 'belum_bayar') {
            $query->doesntHave('pembayaran');
        } elseif (in_array($pembayaranFilter, ['menunggu', 'diterima', 'ditolak'], true)) {
            $query->whereHas('pembayaranTerbaru', function ($qBayar) use ($pembayaranFilter) {
                $qBayar->where('status_verifikasi', $pembayaranFilter);
            });
        }

        $pesananList = $query->get();
        $totalSemua = Pesanan::count();

        return view('admin.pesanan.index', [
            'pesananList' => $pesananList,
            'totalSemua' => $totalSemua,
            'cari' => $cari,
            'statusFilter' => $statusFilter,
            'pembayaranFilter' => $pembayaranFilter,
        ]);
    }

    public function show(string $id_pesanan): View
    {
        $pesanan = Pesanan::query()
            ->with(['pelanggan', 'admin', 'detail.katalog', 'pembayaran.admin'])
            ->findOrFail($id_pesanan);

        // Hitung kecukupan stok terkini per item pesanan (untuk tampilan simulasi sebelum konfirmasi)
        $stokInfo = [];
        $stokCukup = true;

        foreach ($pesanan->detail as $item) {
            $stokSaatIni = (int) StokKatalog::query()
                ->where('sku', $item->sku)
                ->where('ukuran', $item->ukuran)
                ->value('stok');

            $sisa = $stokSaatIni - $item->jumlah;
            if ($sisa < 0) {
                $stokCukup = false;
            }

            $stokInfo[] = [
                'nama_produk' => $item->katalog?->nama_produk ?? $item->sku,
                'sku' => $item->sku,
                'ukuran' => $item->ukuran,
                'jumlah' => $item->jumlah,
                'stok_sekarang' => $stokSaatIni,
                'sisa' => $sisa,
                'cukup' => $sisa >= 0,
            ];
        }

        $statusBerikutnya = match ($pesanan->status) {
            Pesanan::STATUS_DIVERIFIKASI => [Pesanan::STATUS_DIPROSES => 'Diproses (sedang disablon)'],
            Pesanan::STATUS_DIPROSES => [Pesanan::STATUS_SELESAI => 'Selesai (sudah diserahkan)'],
            default => [],
        };

        return view('admin.pesanan.show', [
            'pesanan' => $pesanan,
            'stokInfo' => $stokInfo,
            'stokCukup' => $stokCukup,
            'statusBerikutnya' => $statusBerikutnya,
        ]);
    }

    public function create(): View
    {
        $pelangganList = Pelanggan::query()
            ->where('status', 'aktif')
            ->orderBy('nama')
            ->get();

        $produkList = Katalog::query()
            ->tampil()
            ->with('stok')
            ->orderBy('nama_produk')
            ->get();

        $katalogJson = $produkList->map(fn (Katalog $p) => [
            'sku' => $p->sku,
            'nama_produk' => $p->nama_produk,
            'kategori' => $p->kategori,
            'bahan' => $p->bahan,
            'warna' => $p->warna,
            'harga' => (int) $p->harga,
            'foto_url' => $p->foto ? asset('storage/'.$p->foto) : null,
            'stok' => $p->stokPerUkuran(),
        ])->values();

        $pelangganJson = $pelangganList->map(fn (Pelanggan $plg) => [
            'id_pelanggan' => $plg->id_pelanggan,
            'nama' => $plg->nama,
            'no_hp' => $plg->no_hp,
            'email' => $plg->email,
        ])->values();

        return view('admin.pesanan.create', [
            'pelangganList' => $pelangganList,
            'pelangganJson' => $pelangganJson,
            'produkList' => $produkList,
            'katalogJson' => $katalogJson,
            'ukuranList' => config('toko.ukuran', ['S', 'M', 'L', 'XL', 'XXL']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxDesainKb = (int) config('toko.upload.desain_max_kb', 10240);
        $modePelanggan = (string) $request->input('mode_pelanggan', 'terdaftar');

        if ($modePelanggan === 'baru') {
            $request->merge([
                'no_hp_baru' => FormatHelper::normalisasiNoHp((string) $request->input('no_hp_baru', '')),
            ]);
        }

        $rules = [
            'mode_pelanggan' => ['required', 'in:terdaftar,baru'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.sku' => ['required', 'string', 'max:20'],
            'items.*.ukuran' => ['required', 'string', 'max:20'],
            'items.*.jumlah' => ['required', 'integer', 'min:1', 'max:100000'],
            'file_desain' => ['nullable', 'file', 'mimes:png,jpg,jpeg,pdf', 'max:'.$maxDesainKb],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'metode' => ['required', 'in:tunai,transfer'],
            'konfirmasi_sekarang' => ['nullable', 'boolean'],
        ];

        if ($modePelanggan === 'terdaftar') {
            $rules['id_pelanggan'] = ['required', 'exists:pelanggan,id_pelanggan'];
        } else {
            $rules['nama_baru'] = ['required', 'string', 'max:100'];
            $rules['no_hp_baru'] = ['required', 'string', 'regex:/^08[0-9]{8,13}$/', 'unique:pelanggan,no_hp'];
        }

        $validated = $request->validate($rules, [
            'id_pelanggan.required' => 'Pilih pelanggan terdaftar terlebih dahulu.',
            'nama_baru.required' => 'Nama pelanggan baru wajib diisi.',
            'no_hp_baru.required' => 'Nomor HP pelanggan baru wajib diisi.',
            'no_hp_baru.regex' => 'Nomor HP harus berawalan 08 (10–15 digit).',
            'no_hp_baru.unique' => 'Nomor HP tersebut sudah terdaftar pada pelanggan lain.',
            'items.required' => 'Minimal tambahkan satu item pesanan.',
            'file_desain.mimes' => 'File desain harus berformat PNG, JPG, atau PDF.',
            'file_desain.max' => 'Ukuran file desain melebihi batas maksimal (10 MB).',
        ]);

        // Gabungkan jika ada kombinasi sku+ukuran yang sama
        $agregat = [];
        foreach ($validated['items'] as $row) {
            $sku = trim($row['sku']);
            $ukuran = strtoupper(trim($row['ukuran']));
            $qty = (int) $row['jumlah'];
            $agregat[$sku][$ukuran] = ($agregat[$sku][$ukuran] ?? 0) + $qty;
        }

        $konfirmasiLangsung = $validated['metode'] === Pembayaran::METODE_TUNAI
            && $request->boolean('konfirmasi_sekarang');

        $admin = Auth::guard('admin')->user();
        $tempPasswordFlash = null;

        $pesanan = DB::transaction(function () use (
            $request,
            $validated,
            $modePelanggan,
            $agregat,
            $konfirmasiLangsung,
            $admin,
            &$tempPasswordFlash
        ) {
            if ($modePelanggan === 'terdaftar') {
                $pelanggan = Pelanggan::findOrFail($validated['id_pelanggan']);
                if (! $pelanggan->isAktif()) {
                    throw ValidationException::withMessages([
                        'id_pelanggan' => 'Pelanggan yang dipilih sedang berstatus nonaktif.',
                    ]);
                }
            } else {
                $tempPw = KodeGenerator::passwordSementara();
                $pelanggan = Pelanggan::create([
                    'id_pelanggan' => KodeGenerator::nextPelangganId(),
                    'nama' => trim($validated['nama_baru']),
                    'no_hp' => $validated['no_hp_baru'],
                    'email' => null,
                    'alamat' => null,
                    'password' => $tempPw,
                    'wajib_ganti_password' => true,
                    'status' => 'aktif',
                ]);

                $tempPasswordFlash = [
                    'id' => $pelanggan->id_pelanggan,
                    'nama' => $pelanggan->nama,
                    'no_hp' => $pelanggan->no_hp,
                    'password' => $tempPw,
                ];
            }

            $katalogMap = Katalog::query()
                ->whereIn('sku', array_keys($agregat))
                ->get()
                ->keyBy('sku');

            $detailRows = [];
            $totalHarga = 0;

            foreach ($agregat as $sku => $ukuranQtyMap) {
                $produk = $katalogMap->get($sku);
                if (! $produk) {
                    throw ValidationException::withMessages([
                        'items' => "Produk {$sku} tidak ditemukan.",
                    ]);
                }

                foreach ($ukuranQtyMap as $ukuran => $qty) {
                    $stokRow = StokKatalog::query()
                        ->where('sku', $sku)
                        ->where('ukuran', $ukuran)
                        ->lockForUpdate()
                        ->first();

                    $stokTersedia = (int) ($stokRow?->stok ?? 0);
                    if ($stokTersedia <= 0) {
                        throw ValidationException::withMessages([
                            'items' => "{$produk->nama_produk} ukuran {$ukuran} stoknya 0 (habis).",
                        ]);
                    }
                    if ($qty > $stokTersedia) {
                        throw ValidationException::withMessages([
                            'items' => "Jumlah {$produk->nama_produk} ukuran {$ukuran} ({$qty}) melebihi stok ({$stokTersedia}).",
                        ]);
                    }

                    if ($konfirmasiLangsung && $stokRow) {
                        $stokRow->stok = $stokTersedia - $qty;
                        $stokRow->save();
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
                'id_admin' => $admin->id_admin,
                'tanggal_pesan' => $waktu,
                'file_desain' => $pathDesain,
                'catatan' => isset($validated['catatan']) && trim((string) $validated['catatan']) !== ''
                    ? trim((string) $validated['catatan'])
                    : null,
                'total_harga' => $totalHarga,
                'status' => $konfirmasiLangsung
                    ? Pesanan::STATUS_DIVERIFIKASI
                    : Pesanan::STATUS_MENUNGGU_PEMBAYARAN,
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

            if ($konfirmasiLangsung) {
                Pembayaran::create([
                    'id_pesanan' => $pesanan->id_pesanan,
                    'id_admin' => $admin->id_admin,
                    'nominal' => $totalHarga,
                    'metode' => Pembayaran::METODE_TUNAI,
                    'bukti_bayar' => null,
                    'status_verifikasi' => Pembayaran::VERIFIKASI_DITERIMA,
                    'catatan_admin' => null,
                    'tanggal_bayar' => $waktu,
                ]);
            }

            return $pesanan;
        });

        $redirect = redirect()
            ->route('admin.pesanan.show', $pesanan->id_pesanan)
            ->with('success', $konfirmasiLangsung
                ? "Pesanan {$pesanan->id_pesanan} dibuat, pembayaran tunai dikonfirmasi, dan stok otomatis berkurang."
                : "Pesanan {$pesanan->id_pesanan} berhasil dibuat (status: Menunggu pembayaran).");

        if ($tempPasswordFlash) {
            $redirect->with('temp_password', $tempPasswordFlash);
        }

        return $redirect;
    }

    public function terimaPembayaran(string $id_pesanan): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        DB::transaction(function () use ($id_pesanan, $admin) {
            $pesanan = Pesanan::with(['detail.katalog', 'pembayaran'])
                ->lockForUpdate()
                ->findOrFail($id_pesanan);

            if ($pesanan->status !== Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Pesanan ini tidak lagi berstatus menunggu pembayaran.',
                ]);
            }

            $bayarTerbaru = $pesanan->pembayaran->first();
            if (! $bayarTerbaru || $bayarTerbaru->status_verifikasi !== Pembayaran::VERIFIKASI_MENUNGGU) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Tidak ada bukti pembayaran berstatus menunggu untuk dikonfirmasi.',
                ]);
            }

            $this->periksaDanKurangiStok($pesanan);

            $bayarTerbaru->status_verifikasi = Pembayaran::VERIFIKASI_DITERIMA;
            $bayarTerbaru->id_admin = $admin->id_admin;
            $bayarTerbaru->catatan_admin = null;
            $bayarTerbaru->save();

            $pesanan->status = Pesanan::STATUS_DIVERIFIKASI;
            $pesanan->save();
        });

        return redirect()
            ->route('admin.pesanan.show', $id_pesanan)
            ->with('success', "Pembayaran pesanan {$id_pesanan} diterima. Status menjadi Diverifikasi dan stok telah dikurangi.");
    }

    public function konfirmasiTunai(string $id_pesanan): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        DB::transaction(function () use ($id_pesanan, $admin) {
            $pesanan = Pesanan::with(['detail.katalog'])
                ->lockForUpdate()
                ->findOrFail($id_pesanan);

            if ($pesanan->status !== Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Pesanan ini tidak lagi berstatus menunggu pembayaran.',
                ]);
            }

            $this->periksaDanKurangiStok($pesanan);

            Pembayaran::create([
                'id_pesanan' => $pesanan->id_pesanan,
                'id_admin' => $admin->id_admin,
                'nominal' => (int) $pesanan->total_harga,
                'metode' => Pembayaran::METODE_TUNAI,
                'bukti_bayar' => null,
                'status_verifikasi' => Pembayaran::VERIFIKASI_DITERIMA,
                'catatan_admin' => null,
                'tanggal_bayar' => now(),
            ]);

            $pesanan->status = Pesanan::STATUS_DIVERIFIKASI;
            $pesanan->save();
        });

        return redirect()
            ->route('admin.pesanan.show', $id_pesanan)
            ->with('success', "Pembayaran tunai untuk pesanan {$id_pesanan} dikonfirmasi. Status menjadi Diverifikasi dan stok telah dikurangi.");
    }

    public function tolakPembayaran(Request $request, string $id_pesanan): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_admin' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'catatan_admin.required' => 'Catatan penolakan bukti bayar wajib diisi agar pelanggan mengetahui alasannya.',
            'catatan_admin.min' => 'Catatan penolakan minimal 3 karakter.',
        ]);

        $admin = Auth::guard('admin')->user();

        DB::transaction(function () use ($id_pesanan, $validated, $admin) {
            $pesanan = Pesanan::with('pembayaran')
                ->lockForUpdate()
                ->findOrFail($id_pesanan);

            if ($pesanan->status !== Pesanan::STATUS_MENUNGGU_PEMBAYARAN) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Pesanan ini tidak dapat ditolak pembayarannya.',
                ]);
            }

            $bayarTerbaru = $pesanan->pembayaran->first();
            if (! $bayarTerbaru || $bayarTerbaru->status_verifikasi !== Pembayaran::VERIFIKASI_MENUNGGU) {
                throw ValidationException::withMessages([
                    'pembayaran' => 'Tidak ada bukti pembayaran berstatus menunggu untuk ditolak.',
                ]);
            }

            $bayarTerbaru->status_verifikasi = Pembayaran::VERIFIKASI_DITOLAK;
            $bayarTerbaru->id_admin = $admin->id_admin;
            $bayarTerbaru->catatan_admin = trim($validated['catatan_admin']);
            $bayarTerbaru->save();
        });

        return redirect()
            ->route('admin.pesanan.show', $id_pesanan)
            ->with('success', "Bukti pembayaran pesanan {$id_pesanan} ditolak dengan catatan. Pelanggan dapat mengunggah ulang bukti baru.");
    }

    public function ubahStatus(Request $request, string $id_pesanan): RedirectResponse
    {
        $validated = $request->validate([
            'status_baru' => ['required', 'in:diproses,selesai'],
        ]);

        $pesanan = Pesanan::findOrFail($id_pesanan);

        if ($validated['status_baru'] === Pesanan::STATUS_SELESAI && $pesanan->status !== Pesanan::STATUS_DIPROSES) {
            return back()->withErrors([
                'status_baru' => 'Pesanan hanya dapat diubah menjadi Selesai jika statusnya sudah Diproses.',
            ]);
        }

        $izinkan = ($pesanan->status === Pesanan::STATUS_DIVERIFIKASI && $validated['status_baru'] === Pesanan::STATUS_DIPROSES)
            || ($pesanan->status === Pesanan::STATUS_DIPROSES && $validated['status_baru'] === Pesanan::STATUS_SELESAI);

        if (! $izinkan) {
            return back()->withErrors([
                'status_baru' => 'Perubahan status harus berjalan berurutan: Diverifikasi → Diproses → Selesai.',
            ]);
        }

        $pesanan->status = $validated['status_baru'];
        $pesanan->save();

        $label = $validated['status_baru'] === Pesanan::STATUS_DIPROSES ? 'Diproses' : 'Selesai';

        return redirect()
            ->route('admin.pesanan.show', $id_pesanan)
            ->with('success', "Status pesanan {$id_pesanan} diperbarui menjadi {$label}.");
    }

    public function selesaikan(Request $request, string $id_pesanan): RedirectResponse
    {
        $pesanan = Pesanan::findOrFail($id_pesanan);

        if ($pesanan->status !== Pesanan::STATUS_DIPROSES) {
            return back()->withErrors([
                'status_baru' => 'Pesanan hanya dapat diselesaikan jika statusnya sudah Diproses.',
            ]);
        }

        $pesanan->status = Pesanan::STATUS_SELESAI;
        $pesanan->save();

        if ($request->input('dari') === 'index') {
            $filterParams = array_filter(
                $request->only(['q', 'status', 'pembayaran']),
                fn ($value): bool => $value !== null && $value !== '',
            );

            return redirect()
                ->route('admin.pesanan.index', $filterParams)
                ->with('success', "Pesanan {$id_pesanan} telah diselesaikan.");
        }

        return redirect()
            ->route('admin.pesanan.show', $id_pesanan)
            ->with('success', "Status pesanan {$id_pesanan} diperbarui menjadi Selesai.");
    }

    public function batalkan(Request $request, string $id_pesanan): RedirectResponse
    {
        $validated = $request->validate([
            'catatan_pembatalan' => ['required', 'string', 'min:3', 'max:1000'],
        ], [
            'catatan_pembatalan.required' => 'Catatan pembatalan wajib diisi oleh admin.',
            'catatan_pembatalan.min' => 'Catatan pembatalan minimal 3 karakter.',
        ]);

        $stokDikembalikan = false;

        DB::transaction(function () use ($id_pesanan, $validated, &$stokDikembalikan) {
            $pesanan = Pesanan::with('detail')
                ->lockForUpdate()
                ->findOrFail($id_pesanan);

            if (! $pesanan->bisaDibatalkanAdmin()) {
                throw ValidationException::withMessages([
                    'catatan_pembatalan' => 'Pesanan yang sudah selesai atau sudah dibatalkan tidak dapat dibatalkan lagi.',
                ]);
            }

            if ($pesanan->sudahKurangiStok()) {
                foreach ($pesanan->detail as $item) {
                    $stokRow = StokKatalog::query()
                        ->where('sku', $item->sku)
                        ->where('ukuran', $item->ukuran)
                        ->lockForUpdate()
                        ->first();

                    if ($stokRow) {
                        $stokRow->stok += (int) $item->jumlah;
                        $stokRow->save();
                    }
                }
                $stokDikembalikan = true;
            }

            $pesanan->status = Pesanan::STATUS_DIBATALKAN;
            $pesanan->catatan_pembatalan = trim($validated['catatan_pembatalan']);
            $pesanan->save();
        });

        return redirect()
            ->route('admin.pesanan.show', $id_pesanan)
            ->with('success', $stokDikembalikan
                ? "Pesanan {$id_pesanan} dibatalkan dan seluruh stok produk telah dikembalikan."
                : "Pesanan {$id_pesanan} berhasil dibatalkan.");
    }

    private function periksaDanKurangiStok(Pesanan $pesanan): void
    {
        $stokRows = [];

        foreach ($pesanan->detail as $item) {
            $stokRow = StokKatalog::query()
                ->where('sku', $item->sku)
                ->where('ukuran', $item->ukuran)
                ->lockForUpdate()
                ->first();

            $tersedia = (int) ($stokRow?->stok ?? 0);
            if (! $stokRow || $tersedia < $item->jumlah) {
                $nama = $item->katalog?->nama_produk ?? $item->sku;
                throw ValidationException::withMessages([
                    'pembayaran' => "Konfirmasi ditolak: stok {$nama} ukuran {$item->ukuran} tidak mencukupi (tersedia {$tersedia}, dipesan {$item->jumlah}). Tambah stok di Katalog atau batalkan pesanan.",
                ]);
            }

            $stokRows[] = [$stokRow, (int) $item->jumlah];
        }

        foreach ($stokRows as [$stokRow, $qty]) {
            $stokRow->stok -= $qty;
            $stokRow->save();
        }
    }
}
