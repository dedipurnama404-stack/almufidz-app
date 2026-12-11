<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Katalog;
use App\Models\StokKatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class KatalogAdminController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $kategoriFilter = trim((string) $request->query('kategori', ''));
        $sort = trim((string) $request->query('sort', 'sku_asc'));

        $query = Katalog::query()
            ->with('stok')
            ->withCount('detailPesanan')
            ->withSum('stok as total_stok', 'stok');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari): void {
                $sub->where('sku', 'like', "%{$cari}%")
                    ->orWhere('nama_produk', 'like', "%{$cari}%")
                    ->orWhere('kategori', 'like', "%{$cari}%")
                    ->orWhere('bahan', 'like', "%{$cari}%")
                    ->orWhere('warna', 'like', "%{$cari}%");
            });
        }

        if ($kategoriFilter !== '') {
            $query->where('kategori', $kategoriFilter);
        }

        match ($sort) {
            'sku_desc' => $query->orderByDesc('sku'),
            'nama_asc' => $query->orderBy('nama_produk'),
            'nama_desc' => $query->orderByDesc('nama_produk'),
            'kategori_asc' => $query->orderBy('kategori')->orderBy('nama_produk'),
            'harga_asc' => $query->orderBy('harga')->orderBy('nama_produk'),
            'harga_desc' => $query->orderByDesc('harga')->orderBy('nama_produk'),
            'stok_desc' => $query->orderByRaw('COALESCE(total_stok, 0) DESC')->orderBy('nama_produk'),
            'stok_asc' => $query->orderByRaw('COALESCE(total_stok, 0) ASC')->orderBy('nama_produk'),
            'terbaru' => $query->orderByDesc('created_at')->orderBy('sku'),
            default => $query->orderBy('sku'),
        };

        $produkList = $query->get();
        $totalSemua = Katalog::count();

        $kategoriList = Katalog::query()
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        $skuAturStok = trim((string) $request->query('atur_stok', ''));
        $produkAturStok = $skuAturStok !== ''
            ? ($produkList->firstWhere('sku', $skuAturStok) ?? Katalog::with('stok')->find($skuAturStok))
            : null;

        return view('admin.katalog.index', [
            'produkList' => $produkList,
            'totalSemua' => $totalSemua,
            'cari' => $cari,
            'kategoriFilter' => $kategoriFilter,
            'kategoriList' => $kategoriList,
            'sort' => $sort,
            'produkAturStok' => $produkAturStok,
            'ukuranSaran' => config('toko.ukuran', ['S', 'M', 'L', 'XL', 'XXL']),
        ]);
    }

    public function create(): View
    {
        return view('admin.katalog.form', [
            'produk' => null,
            'stokMap' => [],
            'terkunciSku' => false,
            'kategoriPilihan' => $this->daftarKategoriPilihan(),
            'ukuranSaran' => config('toko.ukuran', ['S', 'M', 'L', 'XL', 'XXL']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $maxFotoKb = (int) config('toko.upload.foto_max_kb', 10240);

        $this->normalisasiInputProduk($request);

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', 'unique:katalog,sku'],
            'nama_produk' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:50'],
            'bahan' => ['required', 'string', 'max:50'],
            'warna' => ['required', 'string', 'max:30'],
            'harga' => ['required', 'integer', 'min:0', 'max:100000000'],
            'status' => ['required', 'in:tampil,disembunyikan'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxFotoKb],
        ], [
            'sku.required' => 'SKU produk wajib diisi.',
            'sku.regex' => 'SKU hanya boleh berisi huruf kapital, angka, dan tanda hubung (-).',
            'sku.unique' => 'SKU tersebut sudah digunakan produk lain.',
            'kategori.required' => 'Kategori produk wajib diisi atau dipilih.',
            'harga.required' => 'Harga satuan wajib diisi.',
            'foto.image' => 'Foto produk harus berupa file gambar (JPG, PNG, WebP).',
            'foto.mimes' => 'Foto produk harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto produk melebihi batas maksimal (10 MB).',
        ]);

        $stokMap = $this->ekstrakUkuranStok($request);

        DB::transaction(function () use ($request, $validated, $stokMap): void {
            $pathFoto = null;
            if ($request->hasFile('foto')) {
                $file = $request->file('foto');
                $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                $pathFoto = $file->storeAs('katalog', $validated['sku'].'_'.time().'.'.$ext, 'public');
            }

            Katalog::create([
                'sku' => $validated['sku'],
                'nama_produk' => trim($validated['nama_produk']),
                'kategori' => trim($validated['kategori']),
                'bahan' => trim($validated['bahan']),
                'warna' => trim($validated['warna']),
                'deskripsi' => isset($validated['deskripsi']) && trim((string) $validated['deskripsi']) !== ''
                    ? trim((string) $validated['deskripsi'])
                    : null,
                'harga' => (int) $validated['harga'],
                'foto' => $pathFoto,
                'status' => $validated['status'],
            ]);

            foreach ($stokMap as $uk => $qty) {
                StokKatalog::create([
                    'sku' => $validated['sku'],
                    'ukuran' => $uk,
                    'stok' => $qty,
                ]);
            }
        });

        return redirect()
            ->route('admin.katalog.index')
            ->with('success', "Produk {$validated['sku']} berhasil ditambahkan ke katalog.");
    }

    public function edit(string $sku): View
    {
        $produk = Katalog::with('stok')->findOrFail($sku);

        return view('admin.katalog.form', [
            'produk' => $produk,
            'stokMap' => $produk->stokPerUkuran(),
            'terkunciSku' => $produk->sudahPernahDipesan(),
            'kategoriPilihan' => $this->daftarKategoriPilihan(),
            'ukuranSaran' => config('toko.ukuran', ['S', 'M', 'L', 'XL', 'XXL']),
        ]);
    }

    public function update(Request $request, string $sku): RedirectResponse
    {
        $produk = Katalog::findOrFail($sku);
        $terkunciSku = $produk->sudahPernahDipesan();
        $maxFotoKb = (int) config('toko.upload.foto_max_kb', 10240);

        $this->normalisasiInputProduk($request, $terkunciSku ? $produk->sku : null, $produk->sku);

        $validated = $request->validate([
            'sku' => ['required', 'string', 'max:20', 'regex:/^[A-Z0-9-]+$/', 'unique:katalog,sku,'.$produk->sku.',sku'],
            'nama_produk' => ['required', 'string', 'max:150'],
            'kategori' => ['required', 'string', 'max:50'],
            'bahan' => ['required', 'string', 'max:50'],
            'warna' => ['required', 'string', 'max:30'],
            'harga' => ['required', 'integer', 'min:0', 'max:100000000'],
            'status' => ['required', 'in:tampil,disembunyikan'],
            'deskripsi' => ['nullable', 'string', 'max:2000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.$maxFotoKb],
        ], [
            'kategori.required' => 'Kategori produk wajib diisi atau dipilih.',
            'harga.required' => 'Harga satuan wajib diisi.',
            'foto.image' => 'Foto produk harus berupa file gambar (JPG, PNG, WebP).',
            'foto.mimes' => 'Foto produk harus berformat JPG, PNG, atau WebP.',
            'foto.max' => 'Ukuran foto produk melebihi batas maksimal (10 MB).',
        ]);

        $stokMap = $this->ekstrakUkuranStok($request);

        DB::transaction(function () use ($request, $produk, $validated, $terkunciSku, $stokMap): void {
            $pathFoto = $produk->foto;
            if ($request->hasFile('foto')) {
                if ($produk->foto && Storage::disk('public')->exists($produk->foto)) {
                    Storage::disk('public')->delete($produk->foto);
                }
                $file = $request->file('foto');
                $ext = strtolower($file->getClientOriginalExtension() ?: 'jpg');
                $pathFoto = $file->storeAs('katalog', $validated['sku'].'_'.time().'.'.$ext, 'public');
            }

            if (! $terkunciSku && $validated['sku'] !== $produk->sku) {
                $produk->sku = $validated['sku'];
            }

            $produk->nama_produk = trim($validated['nama_produk']);
            $produk->kategori = trim($validated['kategori']);
            $produk->bahan = trim($validated['bahan']);
            $produk->warna = trim($validated['warna']);
            $produk->deskripsi = isset($validated['deskripsi']) && trim((string) $validated['deskripsi']) !== ''
                ? trim((string) $validated['deskripsi'])
                : null;
            $produk->harga = (int) $validated['harga'];
            $produk->foto = $pathFoto;
            $produk->status = $validated['status'];
            $produk->save();

            $this->sinkronkanStokProduk($produk->sku, $stokMap);
        });

        return redirect()
            ->route('admin.katalog.index')
            ->with('success', "Produk {$produk->sku} berhasil diperbarui.");
    }

    public function updateStok(Request $request, string $sku): RedirectResponse
    {
        $produk = Katalog::findOrFail($sku);
        $stokMap = $this->ekstrakUkuranStok($request, true);

        DB::transaction(function () use ($produk, $stokMap): void {
            $this->sinkronkanStokProduk($produk->sku, $stokMap);
        });

        $paramsRedirect = $request->boolean('tutup_modal')
            ? []
            : ['atur_stok' => $produk->sku];

        return redirect()
            ->route('admin.katalog.index', $paramsRedirect)
            ->with('success', "Stok untuk {$produk->nama_produk} ({$produk->sku}) berhasil disimpan.");
    }

    public function destroy(string $sku): RedirectResponse
    {
        $produk = Katalog::withCount('detailPesanan')->findOrFail($sku);

        if ($produk->detail_pesanan_count > 0) {
            return redirect()
                ->route('admin.katalog.index')
                ->withErrors([
                    'hapus' => "Produk {$produk->nama_produk} ({$produk->sku}) tidak dapat dihapus karena sudah tercatat pada riwayat pesanan. Silakan ubah statusnya menjadi Disembunyikan.",
                ]);
        }

        $this->hapusProdukBesertaStokDanFoto($produk);

        return redirect()
            ->route('admin.katalog.index')
            ->with('success', "Produk {$produk->nama_produk} ({$produk->sku}) berhasil dihapus dari katalog.");
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'skus' => ['required', 'array', 'min:1'],
            'skus.*' => ['required', 'string', 'exists:katalog,sku'],
            'aksi' => ['required', 'in:tampil,disembunyikan,hapus'],
        ], [
            'skus.required' => 'Pilih minimal satu produk terlebih dahulu.',
            'skus.min' => 'Pilih minimal satu produk terlebih dahulu.',
            'aksi.required' => 'Pilih aksi massal yang ingin diterapkan.',
            'aksi.in' => 'Aksi massal tidak valid.',
        ]);

        $skus = array_values(array_unique($validated['skus']));
        $aksi = $validated['aksi'];

        if ($aksi === 'tampil') {
            Katalog::query()->whereIn('sku', $skus)->update(['status' => 'tampil']);

            return redirect()
                ->route('admin.katalog.index')
                ->with('success', count($skus).' produk berhasil ditampilkan di katalog.');
        }

        if ($aksi === 'disembunyikan') {
            Katalog::query()->whereIn('sku', $skus)->update(['status' => 'disembunyikan']);

            return redirect()
                ->route('admin.katalog.index')
                ->with('success', count($skus).' produk berhasil disembunyikan dari katalog.');
        }

        $produkTerpilih = Katalog::query()
            ->withCount('detailPesanan')
            ->whereIn('sku', $skus)
            ->get();

        $bisaDihapus = $produkTerpilih->where('detail_pesanan_count', 0)->values();
        $tidakBisaDihapus = $produkTerpilih->where('detail_pesanan_count', '>', 0)->values();

        foreach ($bisaDihapus as $produk) {
            $this->hapusProdukBesertaStokDanFoto($produk);
        }

        $redirect = redirect()->route('admin.katalog.index');

        if ($bisaDihapus->isNotEmpty()) {
            $redirect->with('success', $bisaDihapus->count().' produk berhasil dihapus dari katalog.');
        }

        if ($tidakBisaDihapus->isNotEmpty()) {
            $daftarSku = $tidakBisaDihapus->pluck('sku')->implode(', ');
            $redirect->withErrors([
                'hapus' => "Produk ({$daftarSku}) tidak dapat dihapus karena sudah tercatat pada riwayat pesanan. Gunakan aksi Sembunyikan dari katalog.",
            ]);
        }

        return $redirect;
    }

    /**
     * Combine categories already used in database with configured default categories.
     *
     * @return array<int, string>
     */
    private function daftarKategoriPilihan(): array
    {
        $dariDb = Katalog::query()
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori')
            ->all();

        $default = config('toko.kategori_default', ['Kaos', 'Polo', 'Hoodie', 'Jaket', 'Lainnya']);

        $gabung = [];
        $sudahAdaLower = [];

        foreach (array_merge($dariDb, $default) as $kat) {
            $bersih = trim((string) $kat);
            $kunci = mb_strtolower($bersih);
            if ($bersih !== '' && ! isset($sudahAdaLower[$kunci])) {
                $sudahAdaLower[$kunci] = true;
                $gabung[] = $bersih;
            }
        }

        natcasesort($gabung);

        return array_values($gabung);
    }

    private function normalisasiInputProduk(Request $request, ?string $skuTerkunci = null, ?string $skuFallback = null): void
    {
        $sku = $skuTerkunci ?? strtoupper(trim((string) $request->input('sku', $skuFallback ?? '')));

        $hargaRaw = trim((string) $request->input('harga', ''));
        $hargaDigit = preg_replace('/[^0-9]/', '', $hargaRaw);

        $kategori = trim((string) $request->input('kategori', ''));
        if ($kategori === '__baru__') {
            $kategori = trim((string) $request->input('kategori_baru', ''));
        }

        $request->merge([
            'sku' => $sku,
            'kategori' => $kategori,
            'harga' => $hargaDigit !== '' && $hargaDigit !== null ? (int) $hargaDigit : null,
        ]);
    }

    /**
     * Extract size => stock map from either dynamic stok_items rows or associative stok map.
     *
     * @return array<string, int>
     */
    private function ekstrakUkuranStok(Request $request, bool $wajibAdaInput = false): array
    {
        if ($request->has('stok_items') || $request->boolean('stok_items_mode') || $request->boolean('stok_items_present')) {
            $validated = $request->validate([
                'stok_items' => ['nullable', 'array'],
                'stok_items.*.ukuran' => ['nullable', 'string', 'max:20', 'regex:/^[A-Za-z0-9 .\/_-]+$/'],
                'stok_items.*.stok' => ['nullable', 'integer', 'min:0', 'max:1000000'],
            ], [
                'stok_items.*.ukuran.max' => 'Nama ukuran maksimal 20 karakter.',
                'stok_items.*.ukuran.regex' => 'Nama ukuran hanya boleh berisi huruf, angka, spasi, titik, garis miring, atau tanda hubung.',
                'stok_items.*.stok.integer' => 'Jumlah stok harus berupa bilangan bulat.',
                'stok_items.*.stok.min' => 'Jumlah stok tidak boleh kurang dari 0.',
            ]);

            $map = [];
            foreach ($validated['stok_items'] ?? [] as $baris) {
                $ukuran = strtoupper(trim((string) ($baris['ukuran'] ?? '')));
                $rawStok = $baris['stok'] ?? null;

                if ($ukuran === '' && ($rawStok === null || $rawStok === '' || (int) $rawStok === 0)) {
                    continue;
                }

                if ($ukuran === '') {
                    throw ValidationException::withMessages([
                        'stok_items' => 'Nama ukuran wajib diisi apabila jumlah stok diisi.',
                    ]);
                }

                $map[$ukuran] = ($map[$ukuran] ?? 0) + (int) ($rawStok ?? 0);
            }

            return $map;
        }

        if ($request->has('stok') || $wajibAdaInput) {
            $validated = $request->validate([
                'stok' => ['required', 'array'],
                'stok.*' => ['required', 'integer', 'min:0', 'max:1000000'],
            ]);

            $map = [];
            foreach ($validated['stok'] as $ukuran => $qty) {
                $ukBersih = strtoupper(trim((string) $ukuran));
                if ($ukBersih !== '') {
                    $map[$ukBersih] = (int) $qty;
                }
            }

            return $map;
        }

        return [];
    }

    /**
     * Synchronize product sizes and stocks to match the provided size map.
     *
     * @param  array<string, int>  $stokMap
     */
    private function sinkronkanStokProduk(string $sku, array $stokMap): void
    {
        if ($stokMap === []) {
            StokKatalog::query()->where('sku', $sku)->delete();

            return;
        }

        StokKatalog::query()
            ->where('sku', $sku)
            ->whereNotIn('ukuran', array_keys($stokMap))
            ->delete();

        foreach ($stokMap as $ukuran => $qty) {
            StokKatalog::updateOrCreate(
                ['sku' => $sku, 'ukuran' => $ukuran],
                ['stok' => $qty]
            );
        }
    }

    private function hapusProdukBesertaStokDanFoto(Katalog $produk): void
    {
        $fotoLama = $produk->foto;

        DB::transaction(function () use ($produk): void {
            $produk->stok()->delete();
            $produk->delete();
        });

        if ($fotoLama && Storage::disk('public')->exists($fotoLama)) {
            Storage::disk('public')->delete($fotoLama);
        }
    }
}
