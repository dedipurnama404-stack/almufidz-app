<?php

namespace Database\Seeders;

use App\Models\Admin;
use App\Models\Katalog;
use App\Models\Pelanggan;
use App\Models\StokKatalog;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Akun Admin Awal
        Admin::updateOrCreate(
            ['id_admin' => 'ADM001'],
            [
                'nama' => 'Admin Toko',
                'email' => 'admin@almufidzsablon.local',
                'password' => 'admin123',
            ]
        );

        // 2. Contoh Akun Pelanggan Awal
        Pelanggan::updateOrCreate(
            ['id_pelanggan' => 'PLG00001'],
            [
                'nama' => 'Budi Santoso',
                'email' => 'budi.santoso@email.com',
                'no_hp' => '081234567803',
                'alamat' => 'Jl. Merdeka No. 12, Kel. Sukamaju',
                'password' => 'pelanggan123',
                'wajib_ganti_password' => false,
                'status' => 'aktif',
            ]
        );

        Pelanggan::updateOrCreate(
            ['id_pelanggan' => 'PLG00002'],
            [
                'nama' => 'Sari Lestari',
                'email' => null,
                'no_hp' => '081234567802',
                'alamat' => null,
                'password' => 'pelanggan123',
                'wajib_ganti_password' => false,
                'status' => 'aktif',
            ]
        );

        // 3. Contoh Katalog & Stok S-XXL
        $produkList = [
            [
                'sku' => 'KAOS-CTN30-HTM',
                'nama_produk' => 'Kaos Cotton 30s Hitam',
                'kategori' => 'Kaos',
                'bahan' => 'Cotton combed 30s',
                'warna' => 'Hitam',
                'deskripsi' => 'Kaos polos bahan cotton combed 30s warna hitam pekat, adem dan cocok untuk sablon plastisol maupun DTF.',
                'harga' => 75000,
                'foto' => null,
                'status' => 'tampil',
                'stok' => ['S' => 12, 'M' => 20, 'L' => 35, 'XL' => 0, 'XXL' => 8],
            ],
            [
                'sku' => 'KAOS-CTN30-PTH',
                'nama_produk' => 'Kaos Cotton 30s Putih',
                'kategori' => 'Kaos',
                'bahan' => 'Cotton combed 30s',
                'warna' => 'Putih',
                'deskripsi' => 'Kaos cotton combed 30s warna putih bersih, nyaman dipakai harian dan hasil sablon tajam.',
                'harga' => 75000,
                'foto' => null,
                'status' => 'tampil',
                'stok' => ['S' => 10, 'M' => 18, 'L' => 22, 'XL' => 9, 'XXL' => 4],
            ],
            [
                'sku' => 'HOOD-FLC-NVY',
                'nama_produk' => 'Hoodie Fleece Navy',
                'kategori' => 'Hoodie',
                'bahan' => 'Fleece tebal',
                'warna' => 'Navy',
                'deskripsi' => 'Hoodie bahan fleece tebal dan lembut warna biru navy, hangat serta rapi untuk sablon komunitas.',
                'harga' => 185000,
                'foto' => null,
                'status' => 'tampil',
                'stok' => ['S' => 3, 'M' => 14, 'L' => 11, 'XL' => 6, 'XXL' => 2],
            ],
            [
                'sku' => 'POLO-LCT-ABU',
                'nama_produk' => 'Polo Lacoste Abu',
                'kategori' => 'Polo',
                'bahan' => 'Lacoste',
                'warna' => 'Abu-abu',
                'deskripsi' => 'Kaos polo berkerah bahan lacoste warna abu-abu, cocok untuk seragam kantor atau panitia.',
                'harga' => 95000,
                'foto' => null,
                'status' => 'tampil',
                'stok' => ['S' => 5, 'M' => 7, 'L' => 9, 'XL' => 4, 'XXL' => 0],
            ],
            [
                'sku' => 'KAOS-CTN24-MRH',
                'nama_produk' => 'Kaos Cotton 24s Merah',
                'kategori' => 'Kaos',
                'bahan' => 'Cotton combed 24s',
                'warna' => 'Merah',
                'deskripsi' => 'Kaos cotton combed 24s warna merah (sementara disembunyikan karena stok kosong).',
                'harga' => 70000,
                'foto' => null,
                'status' => 'disembunyikan',
                'stok' => ['S' => 0, 'M' => 0, 'L' => 0, 'XL' => 0, 'XXL' => 0],
            ],
        ];

        foreach ($produkList as $item) {
            $stokMap = $item['stok'];
            unset($item['stok']);

            Katalog::updateOrCreate(['sku' => $item['sku']], $item);

            foreach ($stokMap as $ukuran => $jumlah) {
                StokKatalog::updateOrCreate(
                    ['sku' => $item['sku'], 'ukuran' => $ukuran],
                    ['stok' => $jumlah]
                );
            }
        }
    }
}
