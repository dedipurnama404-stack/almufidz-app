<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Katalog;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\StokKatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Console\ServeCommand;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AdminWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private Admin $admin;

    private Pelanggan $budi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->admin = Admin::findOrFail('ADM001');
        $this->budi = Pelanggan::findOrFail('PLG00001');
    }

    public function test_alur_penuh_pesan_tolak_unggah_ulang_terima_proses_selesai(): void
    {
        Storage::fake('local');

        // 1. Pelanggan pesan 2 produk: HOOD-FLC-NVY (M x 2, stok awal 14) + KAOS-CTN30-HTM (L x 3, stok awal 35)
        $this->actingAs($this->budi, 'pelanggan')->post('/pesanan', [
            'items' => [
                ['sku' => 'HOOD-FLC-NVY', 'jumlah' => ['M' => 2]],
                ['sku' => 'KAOS-CTN30-HTM', 'jumlah' => ['L' => 3]],
            ],
        ])->assertRedirect(route('pelanggan.pesanan.index'));

        $pesanan = Pesanan::firstOrFail();

        // 2. Pelanggan unggah bukti #1
        $this->actingAs($this->budi, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/bukti-bayar", [
                'bukti_bayar' => UploadedFile::fake()->create('bukti1.jpg', 60, 'image/jpeg'),
            ])->assertRedirect(route('pelanggan.pesanan.index'));

        // 3. Admin tolak tanpa catatan -> harus gagal validasi
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/tolak-pembayaran", [
                'catatan_admin' => '',
            ])->assertSessionHasErrors('catatan_admin');

        // 4. Admin tolak dengan catatan wajib -> berhasil, status pesanan tetap menunggu_pembayaran
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/tolak-pembayaran", [
                'catatan_admin' => 'Nominal transfer kurang Rp50.000',
            ])->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $this->assertDatabaseHas('pembayaran', [
            'id_pesanan' => $pesanan->id_pesanan,
            'status_verifikasi' => Pembayaran::VERIFIKASI_DITOLAK,
            'catatan_admin' => 'Nominal transfer kurang Rp50.000',
        ]);

        // 5. Pelanggan unggah ulang bukti #2 -> baris baru!
        $this->actingAs($this->budi, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/bukti-bayar", [
                'bukti_bayar' => UploadedFile::fake()->create('bukti2.jpg', 60, 'image/jpeg'),
            ])->assertRedirect(route('pelanggan.pesanan.index'));

        $this->assertSame(2, Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->count());

        // 6. Admin terima pembayaran -> stok berkurang & status jadi diverifikasi
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/terima-pembayaran")
            ->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_DIVERIFIKASI, $pesanan->status);
        $this->assertSame(12, StokKatalog::where('sku', 'HOOD-FLC-NVY')->where('ukuran', 'M')->value('stok'));
        $this->assertSame(32, StokKatalog::where('sku', 'KAOS-CTN30-HTM')->where('ukuran', 'L')->value('stok'));

        // 7. Lompat langsung ke selesai harus ditolak
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/ubah-status", ['status_baru' => 'selesai'])
            ->assertSessionHasErrors('status_baru');

        // 8. Berurutan: diverifikasi -> diproses -> selesai
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/ubah-status", ['status_baru' => 'diproses'])
            ->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/ubah-status", ['status_baru' => 'selesai'])
            ->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->status);
    }

    public function test_konfirmasi_pembayaran_ditolak_jika_stok_berkurang_dan_tidak_cukup(): void
    {
        Storage::fake('local');

        // Budi pesan HOOD-FLC-NVY S x 3 (stok pas 3)
        $this->actingAs($this->budi, 'pelanggan')->post('/pesanan', [
            'items' => [['sku' => 'HOOD-FLC-NVY', 'jumlah' => ['S' => 3]]],
        ]);
        $pesanan = Pesanan::firstOrFail();

        $this->actingAs($this->budi, 'pelanggan')->post("/pesanan/{$pesanan->id_pesanan}/bukti-bayar", [
            'bukti_bayar' => UploadedFile::fake()->create('b.jpg', 50, 'image/jpeg'),
        ]);

        // Stok S turun menjadi 1 sebelum dikonfirmasi
        StokKatalog::where('sku', 'HOOD-FLC-NVY')->where('ukuran', 'S')->update(['stok' => 1]);

        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/terima-pembayaran")
            ->assertSessionHasErrors('pembayaran');

        // Status tetap menunggu_pembayaran dan stok tetap 1 (tidak minus)
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->fresh()->status);
        $this->assertSame(1, StokKatalog::where('sku', 'HOOD-FLC-NVY')->where('ukuran', 'S')->value('stok'));
    }

    public function test_admin_batalkan_pesanan_wajib_catatan_dan_mengembalikan_stok(): void
    {
        // Admin buat pesanan tunai langsung konfirmasi (stok HOOD-FLC-NVY M: 14 -> 10)
        $this->actingAs($this->admin, 'admin')->post('/admin/pesanan', [
            'mode_pelanggan' => 'terdaftar',
            'id_pelanggan' => 'PLG00001',
            'items' => [
                ['sku' => 'HOOD-FLC-NVY', 'ukuran' => 'M', 'jumlah' => 4],
            ],
            'metode' => 'tunai',
            'konfirmasi_sekarang' => '1',
        ]);

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame(Pesanan::STATUS_DIVERIFIKASI, $pesanan->status);
        $this->assertSame(10, StokKatalog::where('sku', 'HOOD-FLC-NVY')->where('ukuran', 'M')->value('stok'));

        // Batalkan tanpa catatan -> gagal validasi
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/batalkan", ['catatan_pembatalan' => ''])
            ->assertSessionHasErrors('catatan_pembatalan');

        // Batalkan dengan catatan -> stok kembali jadi 14
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/batalkan", [
                'catatan_pembatalan' => 'Pelanggan membatalkan langsung di toko',
            ])->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_DIBATALKAN, $pesanan->status);
        $this->assertSame('Pelanggan membatalkan langsung di toko', $pesanan->catatan_pembatalan);
        $this->assertSame(14, StokKatalog::where('sku', 'HOOD-FLC-NVY')->where('ukuran', 'M')->value('stok'));
    }

    public function test_admin_buat_pesanan_dengan_pelanggan_baru_dapat_sandi_sementara(): void
    {
        $response = $this->actingAs($this->admin, 'admin')->post('/admin/pesanan', [
            'mode_pelanggan' => 'baru',
            'nama_baru' => 'Yusuf Ramadhan',
            'no_hp_baru' => '0812-3456-7804',
            'items' => [
                ['sku' => 'KAOS-CTN30-HTM', 'ukuran' => 'M', 'jumlah' => 5],
            ],
            'metode' => 'tunai',
            'konfirmasi_sekarang' => '1',
        ]);

        $pesanan = Pesanan::firstOrFail();
        $response->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));
        $response->assertSessionHas('temp_password');

        $this->assertDatabaseHas('pelanggan', [
            'id_pelanggan' => 'PLG00003',
            'nama' => 'Yusuf Ramadhan',
            'no_hp' => '081234567804',
            'wajib_ganti_password' => true,
        ]);
        $this->assertSame('ADM001', $pesanan->id_admin);
        $this->assertSame(15, StokKatalog::where('sku', 'KAOS-CTN30-HTM')->where('ukuran', 'M')->value('stok'));
    }

    public function test_admin_kelola_katalog_stok_dan_pelanggan(): void
    {
        // Tambah produk baru
        $this->actingAs($this->admin, 'admin')->post('/admin/katalog', [
            'sku' => 'kaos-ctn30-hju',
            'nama_produk' => 'Kaos Cotton 30s Hijau Botol',
            'kategori' => 'Kaos',
            'bahan' => 'Cotton combed 30s',
            'warna' => 'Hijau Botol',
            'harga' => 75000,
            'status' => 'tampil',
            'stok' => ['S' => 10, 'M' => 15, 'L' => 20, 'XL' => 12, 'XXL' => 6],
        ])->assertRedirect(route('admin.katalog.index'));

        $this->assertDatabaseHas('katalog', ['sku' => 'KAOS-CTN30-HJU']);
        $this->assertSame(20, StokKatalog::where('sku', 'KAOS-CTN30-HJU')->where('ukuran', 'L')->value('stok'));

        // Atur stok inline
        $this->actingAs($this->admin, 'admin')->post('/admin/katalog/KAOS-CTN30-HJU/stok', [
            'stok' => ['S' => 5, 'M' => 10, 'L' => 25, 'XL' => 8, 'XXL' => 3],
        ])->assertRedirect(route('admin.katalog.index', ['atur_stok' => 'KAOS-CTN30-HJU']));

        $this->assertSame(25, StokKatalog::where('sku', 'KAOS-CTN30-HJU')->where('ukuran', 'L')->value('stok'));

        // Tambah pelanggan baru oleh admin -> wajib ganti password + flash temp_password
        $this->actingAs($this->admin, 'admin')->post('/admin/pelanggan', [
            'nama' => 'Rina Maharani',
            'no_hp' => '081234567806',
            'email' => 'rina@email.com',
        ])->assertRedirect(route('admin.pelanggan.index'))->assertSessionHas('temp_password');

        // Reset sandi & toggle status
        $this->actingAs($this->admin, 'admin')
            ->post('/admin/pelanggan/PLG00001/reset-password')
            ->assertRedirect(route('admin.pelanggan.index'))
            ->assertSessionHas('temp_password');

        $this->assertTrue((bool) Pelanggan::findOrFail('PLG00001')->wajib_ganti_password);

        $this->actingAs($this->admin, 'admin')
            ->post('/admin/pelanggan/PLG00001/toggle-status')
            ->assertRedirect(route('admin.pelanggan.index'));

        $this->assertSame('nonaktif', Pelanggan::findOrFail('PLG00001')->status);

        // Semua halaman utama admin merender 200 OK
        $this->actingAs($this->admin, 'admin')->get('/admin/pesanan')->assertOk();
        $this->actingAs($this->admin, 'admin')->get('/admin/pesanan/buat')->assertOk();
        $this->actingAs($this->admin, 'admin')->get('/admin/katalog')->assertOk();
        $this->actingAs($this->admin, 'admin')->get('/admin/katalog/tambah')->assertOk();
        $this->actingAs($this->admin, 'admin')->get('/admin/katalog/KAOS-CTN30-HJU/ubah')->assertOk();
        $this->actingAs($this->admin, 'admin')->get('/admin/pelanggan')->assertOk();
    }

    public function test_unggah_foto_katalog_dan_desain_admin_mendukung_batas_10mb_serta_serve_command_mengatur_temp_dir(): void
    {
        Storage::fake('public');
        Storage::fake('local');

        // Foto produk > 10 MB (10241 KB) ditolak
        $this->actingAs($this->admin, 'admin')
            ->post('/admin/katalog', [
                'sku' => 'KAOS-10MB-TST',
                'nama_produk' => 'Kaos Test 10MB',
                'kategori' => 'Kaos',
                'bahan' => 'Cotton combed 30s',
                'warna' => 'Putih',
                'harga' => 70000,
                'status' => 'tampil',
                'foto' => UploadedFile::fake()->image('foto-besar.jpg')->size(10241),
                'stok' => ['S' => 5, 'M' => 5, 'L' => 5, 'XL' => 5, 'XXL' => 5],
            ])
            ->assertSessionHasErrors([
                'foto' => 'Ukuran foto produk melebihi batas maksimal (10 MB).',
            ]);

        // Foto produk 8 MB (8192 KB, dulu gagal di batas 2 MB) diterima
        $this->actingAs($this->admin, 'admin')
            ->post('/admin/katalog', [
                'sku' => 'KAOS-10MB-TST',
                'nama_produk' => 'Kaos Test 10MB',
                'kategori' => 'Kaos',
                'bahan' => 'Cotton combed 30s',
                'warna' => 'Putih',
                'harga' => 70000,
                'status' => 'tampil',
                'foto' => UploadedFile::fake()->image('foto-8mb.jpg')->size(8192),
                'stok' => ['S' => 5, 'M' => 5, 'L' => 5, 'XL' => 5, 'XXL' => 5],
            ])
            ->assertRedirect(route('admin.katalog.index'));

        $katalog = Katalog::findOrFail('KAOS-10MB-TST');
        $this->assertNotNull($katalog->foto);
        Storage::disk('public')->assertExists($katalog->foto);

        // Desain pesanan admin > 10 MB ditolak
        $this->actingAs($this->admin, 'admin')
            ->post('/admin/pesanan', [
                'mode_pelanggan' => 'terdaftar',
                'id_pelanggan' => 'PLG00001',
                'items' => [
                    ['sku' => 'KAOS-10MB-TST', 'ukuran' => 'M', 'jumlah' => 1],
                ],
                'file_desain' => UploadedFile::fake()->create('desain-admin-besar.pdf', 10241, 'application/pdf'),
                'metode' => 'transfer',
            ])
            ->assertSessionHasErrors([
                'file_desain' => 'Ukuran file desain melebihi batas maksimal (10 MB).',
            ]);

        // Pastikan ServeCommand yang terpasang adalah kustom dengan variabel TEMP/TMP & batas PHP >= 12M
        $serve = $this->app->make(ServeCommand::class);
        $this->assertInstanceOf(\App\Console\Commands\ServeCommand::class, $serve);
        $this->assertContains('TEMP', ServeCommand::$passthroughVariables);
        $this->assertContains('TMP', ServeCommand::$passthroughVariables);
    }

    public function test_tombol_selesaikan_di_dashboard_dan_detail_hanya_mengizinkan_pesanan_yang_sudah_diproses(): void
    {
        $this->actingAs($this->admin, 'admin')->post('/admin/pesanan', [
            'mode_pelanggan' => 'terdaftar',
            'id_pelanggan' => 'PLG00001',
            'items' => [
                ['sku' => 'HOOD-FLC-NVY', 'ukuran' => 'M', 'jumlah' => 1],
            ],
            'metode' => 'tunai',
            'konfirmasi_sekarang' => '1',
        ]);

        $pesanan = Pesanan::firstOrFail();
        $this->assertSame(Pesanan::STATUS_DIVERIFIKASI, $pesanan->status);

        // Tamu tanpa login admin ditolak ke halaman login admin
        auth('admin')->logout();
        $this->post("/admin/pesanan/{$pesanan->id_pesanan}/selesaikan")
            ->assertRedirect(route('admin.login'));

        // Halaman detail menampilkan opsi Selesai dengan keterangan syarat sudah Diproses
        $this->actingAs($this->admin, 'admin')
            ->get("/admin/pesanan/{$pesanan->id_pesanan}")
            ->assertOk()
            ->assertSee('Diproses (sedang disablon)')
            ->assertSee('Selesai (aktif jika sudah Diproses)');

        // Gagal menyelesaikan pesanan dari tombol selesaikan jika status masih diverifikasi (belum diproses)
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/selesaikan", ['dari' => 'index'])
            ->assertSessionHasErrors([
                'status_baru' => 'Pesanan hanya dapat diselesaikan jika statusnya sudah Diproses.',
            ]);

        $this->assertSame(Pesanan::STATUS_DIVERIFIKASI, $pesanan->fresh()->status);

        // Ubah ke Diproses terlebih dahulu
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/ubah-status", ['status_baru' => 'diproses'])
            ->assertRedirect(route('admin.pesanan.show', $pesanan->id_pesanan));

        $this->assertSame(Pesanan::STATUS_DIPROSES, $pesanan->fresh()->status);

        // Dashboard menampilkan form tombol Selesaikan aktif untuk pesanan berstatus Diproses
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/pesanan?status=diproses')
            ->assertOk()
            ->assertSee(route('admin.pesanan.selesaikan', $pesanan->id_pesanan));

        // Klik tombol Selesaikan dari dashboard -> status berubah menjadi Selesai & kembali ke dashboard dengan filter terjaga
        $this->actingAs($this->admin, 'admin')
            ->post("/admin/pesanan/{$pesanan->id_pesanan}/selesaikan", [
                'dari' => 'index',
                'status' => 'diproses',
            ])
            ->assertRedirect(route('admin.pesanan.index', ['status' => 'diproses']));

        $this->assertSame(Pesanan::STATUS_SELESAI, $pesanan->fresh()->status);
    }

    public function test_katalog_hapus_satuan_aksi_massal_modal_tersembunyi_dan_urutan_filter_pesanan(): void
    {
        Storage::fake('public');

        // 1. Halaman katalog & pelanggan menyembunyikan modal form secara bawaan, dan filter Pembayaran berada sebelum Status pesanan
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/katalog')
            ->assertOk()
            ->assertSee('id="modal-atur-stok" class="modal-backdrop" hidden', false);

        $this->actingAs($this->admin, 'admin')
            ->get('/admin/pelanggan')
            ->assertOk()
            ->assertSee('+ Tambah pelanggan baru')
            ->assertSee('id="modal-tambah-pelanggan" class="modal-backdrop" hidden', false);

        $this->actingAs($this->admin, 'admin')
            ->get('/admin/pesanan')
            ->assertOk()
            ->assertSeeInOrder(['<label for="pembayaran">Pembayaran</label>', '<label for="status">Status pesanan</label>'], false);

        // 2. Tambah 1 produk dengan foto untuk diuji hapus satuan, dan buat 1 pesanan pada HOOD-FLC-NVY agar terkunci riwayat
        $this->actingAs($this->admin, 'admin')->post('/admin/katalog', [
            'sku' => 'KAOS-HPS-01',
            'nama_produk' => 'Kaos Uji Hapus',
            'kategori' => 'Kaos',
            'bahan' => 'Cotton 30s',
            'warna' => 'Biru',
            'harga' => 65000,
            'status' => 'tampil',
            'foto' => UploadedFile::fake()->image('hapus.jpg'),
            'stok' => ['S' => 2, 'M' => 3, 'L' => 4, 'XL' => 1, 'XXL' => 0],
        ])->assertRedirect(route('admin.katalog.index'));

        $produkHapus = Katalog::findOrFail('KAOS-HPS-01');
        $fotoPath = $produkHapus->foto;
        Storage::disk('public')->assertExists($fotoPath);

        $this->actingAs($this->budi, 'pelanggan')->post('/pesanan', [
            'items' => [['sku' => 'HOOD-FLC-NVY', 'jumlah' => ['M' => 1]]],
        ]);

        // 3. Hapus satuan produk tanpa riwayat pesanan -> produk, stok, dan foto terhapus
        $this->actingAs($this->admin, 'admin')
            ->delete('/admin/katalog/KAOS-HPS-01')
            ->assertRedirect(route('admin.katalog.index'));

        $this->assertDatabaseMissing('katalog', ['sku' => 'KAOS-HPS-01']);
        $this->assertDatabaseMissing('stok_katalog', ['sku' => 'KAOS-HPS-01']);
        Storage::disk('public')->assertMissing($fotoPath);

        // 4. Hapus satuan produk yang sudah punya riwayat pesanan -> ditolak dengan pesan jelas
        $this->actingAs($this->admin, 'admin')
            ->delete('/admin/katalog/HOOD-FLC-NVY')
            ->assertRedirect(route('admin.katalog.index'))
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseHas('katalog', ['sku' => 'HOOD-FLC-NVY']);

        // 5. Aksi massal: sembunyikan & tampilkan beberapa item sekaligus
        $this->actingAs($this->admin, 'admin')
            ->post('/admin/katalog/aksi-massal', [
                'skus' => ['KAOS-CTN30-PTH', 'POLO-LCT-ABU'],
                'aksi' => 'disembunyikan',
            ])
            ->assertRedirect(route('admin.katalog.index'));

        $this->assertSame('disembunyikan', Katalog::findOrFail('KAOS-CTN30-PTH')->status);
        $this->assertSame('disembunyikan', Katalog::findOrFail('POLO-LCT-ABU')->status);

        $this->actingAs($this->admin, 'admin')
            ->post('/admin/katalog/aksi-massal', [
                'skus' => ['KAOS-CTN30-PTH', 'POLO-LCT-ABU'],
                'aksi' => 'tampil',
            ])
            ->assertRedirect(route('admin.katalog.index'));

        $this->assertSame('tampil', Katalog::findOrFail('KAOS-CTN30-PTH')->status);

        // 6. Aksi massal hapus campuran (1 produk belum dipesan + 1 produk sudah dipesan)
        $this->actingAs($this->admin, 'admin')
            ->post('/admin/katalog/aksi-massal', [
                'skus' => ['POLO-LCT-ABU', 'HOOD-FLC-NVY'],
                'aksi' => 'hapus',
            ])
            ->assertRedirect(route('admin.katalog.index'))
            ->assertSessionHas('success')
            ->assertSessionHasErrors('hapus');

        $this->assertDatabaseMissing('katalog', ['sku' => 'POLO-LCT-ABU']);
        $this->assertDatabaseMissing('stok_katalog', ['sku' => 'POLO-LCT-ABU']);
        $this->assertDatabaseHas('katalog', ['sku' => 'HOOD-FLC-NVY']);
    }

    public function test_katalog_search_sort_kategori_baru_harga_ribuan_ukuran_dinamis_dan_preview_pesanan_admin(): void
    {
        Storage::fake('public');

        // 1. Tambah produk dengan kategori baru ("Jersey"), harga berformat "Rp. 125.000", foto, & ukuran dinamis ("ALL SIZE" + "3XL")
        $this->actingAs($this->admin, 'admin')
            ->post('/admin/katalog', [
                'sku' => 'JRS-DRY-NVY',
                'nama_produk' => 'Jersey Dryfit Custom',
                'kategori' => '__baru__',
                'kategori_baru' => 'Jersey',
                'bahan' => 'Dryfit Milano',
                'warna' => 'Navy',
                'harga' => 'Rp. 125.000',
                'status' => 'tampil',
                'foto' => UploadedFile::fake()->image('jersey.jpg'),
                'stok_items' => [
                    ['ukuran' => 'all size', 'stok' => 15],
                    ['ukuran' => '3xl', 'stok' => 8],
                    ['ukuran' => '', 'stok' => 0],
                ],
            ])
            ->assertRedirect(route('admin.katalog.index'));

        $jersey = Katalog::with('stok')->findOrFail('JRS-DRY-NVY');
        $this->assertSame('Jersey', $jersey->kategori);
        $this->assertSame(125000, $jersey->harga);
        $this->assertSame(['3XL' => 8, 'ALL SIZE' => 15], $jersey->stokPerUkuran());
        $this->assertDatabaseMissing('stok_katalog', ['sku' => 'JRS-DRY-NVY', 'ukuran' => 'S']);

        // 2. Kategori baru "Jersey" otomatis muncul sebagai pilihan yang sudah pernah digunakan di form tambah berikutnya
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/katalog/tambah')
            ->assertOk()
            ->assertSee('<option value="Jersey"', false)
            ->assertSee('btn-toggle-sidebar', false)
            ->assertSee('admin-account-float', false);

        // 3. Search, Filter Kategori, dan Sorting harga di /admin/katalog
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/katalog?kategori=Jersey')
            ->assertOk()
            ->assertSee('Jersey Dryfit Custom')
            ->assertDontSee('Hoodie Fleece Navy');

        $this->actingAs($this->admin, 'admin')
            ->get('/admin/katalog?q=Dryfit')
            ->assertOk()
            ->assertSee('JRS-DRY-NVY')
            ->assertDontSee('POLO-LCT-ABU');

        $this->actingAs($this->admin, 'admin')
            ->get('/admin/katalog?sort=harga_desc')
            ->assertOk()
            ->assertSeeInOrder(['Hoodie Fleece Navy', 'Jersey Dryfit Custom', 'Polo Lacoste Abu']);

        // 4. Halaman Buat Pesanan Admin menyertakan foto_url untuk preview gambar & mendukung pemesanan ukuran kustom "ALL SIZE"
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/pesanan/buat')
            ->assertOk()
            ->assertSee('foto_url', false)
            ->assertSee('prod-picker-trigger', false);

        $this->actingAs($this->admin, 'admin')
            ->post('/admin/pesanan', [
                'mode_pelanggan' => 'terdaftar',
                'id_pelanggan' => 'PLG00001',
                'items' => [
                    ['sku' => 'JRS-DRY-NVY', 'ukuran' => 'ALL SIZE', 'jumlah' => 3],
                ],
                'metode' => 'tunai',
                'konfirmasi_sekarang' => '1',
            ])
            ->assertSessionHasNoErrors();

        $this->assertSame(12, StokKatalog::where('sku', 'JRS-DRY-NVY')->where('ukuran', 'ALL SIZE')->value('stok'));
    }

    public function test_dashboard_utama_admin_laporan_lengkap_ekspor_csv_dan_pencarian_pelanggan_buat_pesanan(): void
    {
        // Tamu tanpa login admin diarahkan ke login saat membuka dashboard atau laporan
        $this->get('/admin/dashboard')->assertRedirect(route('admin.login'));
        $this->get('/admin/laporan')->assertRedirect(route('admin.login'));

        // Akses /admin otomatis mengarah ke /admin/dashboard
        $this->actingAs($this->admin, 'admin')
            ->get('/admin')
            ->assertRedirect(route('admin.dashboard'));

        // Buat 1 pesanan tunai terkonfirmasi (2 pcs HOOD-FLC-NVY @ 185.000 = Rp370.000)
        $this->actingAs($this->admin, 'admin')->post('/admin/pesanan', [
            'mode_pelanggan' => 'terdaftar',
            'id_pelanggan' => 'PLG00001',
            'items' => [
                ['sku' => 'HOOD-FLC-NVY', 'ukuran' => 'M', 'jumlah' => 2],
            ],
            'metode' => 'tunai',
            'konfirmasi_sekarang' => '1',
        ]);

        $pesanan = Pesanan::firstOrFail();

        // 1. Dashboard utama menampilkan ringkasan jumlah produk, pesanan, pelanggan, dan pendapatan
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/dashboard')
            ->assertOk()
            ->assertSee('Dashboard')
            ->assertSee('Rp370.000')
            ->assertSee('Jumlah pesanan')
            ->assertSee('Jumlah produk katalog')
            ->assertSee('Jumlah pelanggan')
            ->assertSee($pesanan->id_pesanan);

        // 2. Halaman Buat Pesanan memiliki searchable pelanggan picker
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/pesanan/buat')
            ->assertOk()
            ->assertSee('plg-picker-trigger', false)
            ->assertSee('pelangganAdmin', false)
            ->assertSee('Budi Santoso');

        // 3. Halaman Laporan Lengkap menyajikan metrik mendalam, rekap produk/kategori/pelanggan, dan filter periode
        $this->actingAs($this->admin, 'admin')
            ->get('/admin/laporan?periode=hari_ini')
            ->assertOk()
            ->assertSee('Laporan lengkap')
            ->assertSee('Rp370.000')
            ->assertSee('2 pcs')
            ->assertSee('Hoodie Fleece Navy')
            ->assertSee('Budi Santoso')
            ->assertSee($pesanan->id_pesanan);

        // 4. Ekspor CSV laporan mengunduh berkas CSV berisi transaksi pesanan
        $csvResponse = $this->actingAs($this->admin, 'admin')
            ->get('/admin/laporan/ekspor-csv?periode=semua');

        $csvResponse->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvResponse->headers->get('Content-Type'));
        $this->assertStringContainsString($pesanan->id_pesanan, $csvResponse->streamedContent());
        $this->assertStringContainsString('Budi Santoso', $csvResponse->streamedContent());
    }
}
