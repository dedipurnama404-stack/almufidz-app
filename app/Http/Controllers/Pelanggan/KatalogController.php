<?php

namespace App\Http\Controllers\Pelanggan;

use App\Http\Controllers\Controller;
use App\Models\Katalog;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function index(Request $request): View
    {
        $cari = trim((string) $request->query('q', ''));
        $kategori = trim((string) $request->query('kategori', ''));

        $query = Katalog::query()
            ->tampil()
            ->with('stok')
            ->orderBy('nama_produk');

        if ($cari !== '') {
            $query->where(function ($sub) use ($cari) {
                $sub->where('nama_produk', 'like', "%{$cari}%")
                    ->orWhere('sku', 'like', "%{$cari}%")
                    ->orWhere('bahan', 'like', "%{$cari}%")
                    ->orWhere('warna', 'like', "%{$cari}%");
            });
        }

        if ($kategori !== '') {
            $query->where('kategori', $kategori);
        }

        $produkList = $query->get();

        $kategoriList = Katalog::query()
            ->tampil()
            ->select('kategori')
            ->distinct()
            ->orderBy('kategori')
            ->pluck('kategori');

        return view('pelanggan.katalog', [
            'produkList' => $produkList,
            'kategoriList' => $kategoriList,
            'cari' => $cari,
            'kategoriAktif' => $kategori,
        ]);
    }
}
