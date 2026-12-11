<?php

namespace Tests\Feature;

use App\Models\Admin;
use App\Models\Pelanggan;
use App\Models\Pembayaran;
use App\Models\Pesanan;
use App\Models\StokKatalog;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuthAndPelangganTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_halaman_utama_menampilkan_login_pelanggan(): void
    {
        $response = $this->get('/');

        $response->assertOk();
        $response->assertSee('Masuk');
        $response->assertSee('Daftar akun baru');
        $response->assertSee('Masuk sebagai admin');
    }

    public function test_registrasi_pelanggan_menormalisasi_no_hp_dan_membuat_id_otomatis(): void
    {
        $response = $this->post('/daftar', [
            'nama' => 'Hendra Wijaya',
            'no_hp' => '+62 813-9999-0001',
            'email' => 'Hendra.W@Email.com',
            'alamat' => 'Jl. Mawar No. 5',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('pelanggan.katalog'));
        $this->assertAuthenticated('pelanggan');

        $this->assertDatabaseHas('pelanggan', [
            'id_pelanggan' => 'PLG00003',
            'nama' => 'Hendra Wijaya',
            'no_hp' => '081399990001',
            'email' => 'hendra.w@email.com',
            'status' => 'aktif',
            'wajib_ganti_password' => false,
        ]);
    }

    public function test_login_pelanggan_bisa_pakai_nomor_hp_berformat_atau_email(): void
    {
        $this->post('/masuk', [
            'identitas' => '0812-3456-7803',
            'password' => 'pelanggan123',
        ])->assertRedirect(route('pelanggan.katalog'));

        $this->post('/keluar')->assertRedirect(route('login'));

        $this->post('/masuk', [
            'identitas' => 'budi.santoso@email.com',
            'password' => 'pelanggan123',
        ])->assertRedirect(route('pelanggan.katalog'));
    }

    public function test_pelanggan_nonaktif_tidak_bisa_masuk(): void
    {
        Pelanggan::where('id_pelanggan', 'PLG00001')->update(['status' => 'nonaktif']);

        $response = $this->post('/masuk', [
            'identitas' => '081234567803',
            'password' => 'pelanggan123',
        ]);

        $response->assertSessionHasErrors('identitas');
        $this->assertGuest('pelanggan');
    }

    public function test_wajib_ganti_password_memaksa_ke_halaman_ganti_sandi(): void
    {
        $pelanggan = Pelanggan::findOrFail('PLG00001');
        $pelanggan->update(['wajib_ganti_password' => true]);

        $this->post('/masuk', [
            'identitas' => '081234567803',
            'password' => 'pelanggan123',
        ])->assertRedirect(route('pelanggan.ganti-password'));

        // Coba akses katalog langsung tetap dipaksa ganti password
        $this->get('/katalog')->assertRedirect(route('pelanggan.ganti-password'));

        // Ganti password baru
        $this->post('/wajib-ganti-password', [
            'password' => 'sandibaru999',
            'password_confirmation' => 'sandibaru999',
        ])->assertRedirect(route('pelanggan.katalog'));

        $pelanggan->refresh();
        $this->assertFalse($pelanggan->wajib_ganti_password);
        $this->assertTrue(Hash::check('sandibaru999', $pelanggan->password));
    }

    public function test_login_admin_terpisah_dan_artisan_reset_password(): void
    {
        $this->post('/admin/login', [
            'email' => 'admin@almufidzsablon.local',
            'password' => 'admin123',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticated('admin');
        $this->assertGuest('pelanggan');

        $this->artisan('admin:reset-password', [
            'email' => 'admin@almufidzsablon.local',
            '--password' => 'adminbaru99',
        ])->assertExitCode(0);

        $admin = Admin::findOrFail('ADM001');
        $this->assertTrue(Hash::check('adminbaru99', $admin->password));
    }

    public function test_katalog_pelanggan_hanya_menampilkan_produk_tampil(): void
    {
        $budi = Pelanggan::findOrFail('PLG00001');

        $response = $this->actingAs($budi, 'pelanggan')->get('/katalog');

        $response->assertOk();
        $response->assertSee('Kaos Cotton 30s Hitam');
        $response->assertSee('Hoodie Fleece Navy');
        $response->assertDontSee('Kaos Cotton 24s Merah');
    }

    public function test_pelanggan_bisa_buat_pesanan_multi_produk_dan_stok_belum_berkurang(): void
    {
        Storage::fake('local');
        $budi = Pelanggan::findOrFail('PLG00001');

        $response = $this->actingAs($budi, 'pelanggan')->post('/pesanan', [
            'items' => [
                [
                    'sku' => 'HOOD-FLC-NVY',
                    'jumlah' => ['S' => 0, 'M' => 2, 'L' => 0, 'XL' => 0, 'XXL' => 0],
                ],
                [
                    'sku' => 'KAOS-CTN30-HTM',
                    'jumlah' => ['S' => 0, 'M' => 0, 'L' => 3, 'XL' => 0, 'XXL' => 0],
                ],
            ],
            'file_desain' => UploadedFile::fake()->create('desain-budi.png', 120, 'image/png'),
            'catatan' => 'Logo di dada kiri',
        ]);

        $response->assertRedirect(route('pelanggan.pesanan.index'));

        $pesanan = Pesanan::with('detail')->first();
        $this->assertNotNull($pesanan);
        $this->assertSame('PLG00001', $pesanan->id_pelanggan);
        $this->assertSame(595000, $pesanan->total_harga); // (2*185000) + (3*75000)
        $this->assertSame(Pesanan::STATUS_MENUNGGU_PEMBAYARAN, $pesanan->status);
        $this->assertCount(2, $pesanan->detail);

        // Pastikan stok BELUM berkurang saat pesanan baru dibuat
        $this->assertSame(14, StokKatalog::where('sku', 'HOOD-FLC-NVY')->where('ukuran', 'M')->value('stok'));
        $this->assertSame(35, StokKatalog::where('sku', 'KAOS-CTN30-HTM')->where('ukuran', 'L')->value('stok'));
    }

    public function test_pesanan_ditolak_jika_ukuran_stok_nol_atau_melebihi_stok(): void
    {
        $budi = Pelanggan::findOrFail('PLG00001');

        // XL pada KAOS-CTN30-HTM stoknya 0
        $this->actingAs($budi, 'pelanggan')->post('/pesanan', [
            'items' => [
                [
                    'sku' => 'KAOS-CTN30-HTM',
                    'jumlah' => ['XL' => 1],
                ],
            ],
        ])->assertSessionHasErrors('items');

        // S pada HOOD-FLC-NVY stoknya 3, pesan 5
        $this->actingAs($budi, 'pelanggan')->post('/pesanan', [
            'items' => [
                [
                    'sku' => 'HOOD-FLC-NVY',
                    'jumlah' => ['S' => 5],
                ],
            ],
        ])->assertSessionHasErrors('items');
    }

    public function test_upload_bukti_baris_baru_isolasi_kepemilikan_dan_pembatalan_pelanggan(): void
    {
        Storage::fake('local');
        $budi = Pelanggan::findOrFail('PLG00001');
        $sari = Pelanggan::findOrFail('PLG00002');

        // Budi buat pesanan
        $this->actingAs($budi, 'pelanggan')->post('/pesanan', [
            'items' => [
                ['sku' => 'HOOD-FLC-NVY', 'jumlah' => ['M' => 1]],
            ],
        ]);
        $pesanan = Pesanan::firstOrFail();

        // Sari tidak boleh upload bukti atau membatalkan pesanan Budi
        $this->actingAs($sari, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/bukti-bayar", [
                'bukti_bayar' => UploadedFile::fake()->create('hack.jpg', 50, 'image/jpeg'),
            ])
            ->assertForbidden();

        $this->actingAs($sari, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/batalkan")
            ->assertForbidden();

        // Budi upload bukti #1
        $this->actingAs($budi, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/bukti-bayar", [
                'bukti_bayar' => UploadedFile::fake()->create('bukti1.jpg', 80, 'image/jpeg'),
            ])
            ->assertRedirect(route('pelanggan.pesanan.index'));

        $this->assertSame(1, Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->count());

        // Simulasikan admin menolak bukti #1 dengan catatan
        $bayar1 = Pembayaran::firstOrFail();
        $bayar1->update([
            'id_admin' => 'ADM001',
            'status_verifikasi' => Pembayaran::VERIFIKASI_DITOLAK,
            'catatan_admin' => 'Foto buram, mohon unggah ulang.',
        ]);

        // Budi unggah ulang bukti -> harus masuk BARIS BARU (#2), history #1 tetap tersimpan
        $this->actingAs($budi, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/bukti-bayar", [
                'bukti_bayar' => UploadedFile::fake()->create('bukti2.jpg', 80, 'image/jpeg'),
            ])
            ->assertRedirect(route('pelanggan.pesanan.index'));

        $this->assertSame(2, Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->count());

        // Halaman Pesanan Saya menampilkan catatan penolakan #1 dan status menunggu #2
        $this->actingAs($budi, 'pelanggan')
            ->get('/pesanan-saya')
            ->assertOk()
            ->assertSee('Foto buram, mohon unggah ulang.')
            ->assertSee('Menunggu verifikasi');

        // Budi masih boleh membatalkan karena belum diverifikasi
        $this->actingAs($budi, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/batalkan")
            ->assertRedirect(route('pelanggan.pesanan.index'));

        $pesanan->refresh();
        $this->assertSame(Pesanan::STATUS_DIBATALKAN, $pesanan->status);
    }

    public function test_unggah_bukti_bayar_dan_desain_pelanggan_menerima_hingga_10mb_dan_menolak_lebih_dari_10mb(): void
    {
        Storage::fake('local');
        $budi = Pelanggan::findOrFail('PLG00001');

        // Desain > 10 MB (10241 KB) ditolak dengan pesan 10 MB
        $this->actingAs($budi, 'pelanggan')
            ->post('/pesanan', [
                'items' => [
                    ['sku' => 'HOOD-FLC-NVY', 'jumlah' => ['M' => 1]],
                ],
                'file_desain' => UploadedFile::fake()->create('desain-besar.pdf', 10241, 'application/pdf'),
            ])
            ->assertSessionHasErrors([
                'file_desain' => 'Ukuran file desain melebihi batas maksimal (10 MB).',
            ]);

        // Desain 10 MB (10240 KB) diterima
        $this->actingAs($budi, 'pelanggan')
            ->post('/pesanan', [
                'items' => [
                    ['sku' => 'HOOD-FLC-NVY', 'jumlah' => ['M' => 1]],
                ],
                'file_desain' => UploadedFile::fake()->create('desain-10mb.pdf', 10240, 'application/pdf'),
            ])
            ->assertRedirect(route('pelanggan.pesanan.index'));

        $pesanan = Pesanan::firstOrFail();
        $this->assertNotNull($pesanan->file_desain);
        Storage::disk('local')->assertExists($pesanan->file_desain);

        // Bukti bayar > 10 MB (10241 KB) ditolak dengan pesan 10 MB
        $this->actingAs($budi, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/bukti-bayar", [
                'bukti_bayar' => UploadedFile::fake()->create('bukti-besar.jpg', 10241, 'image/jpeg'),
            ])
            ->assertSessionHasErrors([
                'bukti_bayar' => 'Ukuran bukti bayar melebihi batas maksimal (10 MB).',
            ]);

        // Bukti bayar 8 MB (8192 KB, dulu gagal di batas 5 MB) diterima
        $this->actingAs($budi, 'pelanggan')
            ->post("/pesanan/{$pesanan->id_pesanan}/bukti-bayar", [
                'bukti_bayar' => UploadedFile::fake()->create('bukti-8mb.jpg', 8192, 'image/jpeg'),
            ])
            ->assertRedirect(route('pelanggan.pesanan.index'));

        $pembayaran = Pembayaran::where('id_pesanan', $pesanan->id_pesanan)->firstOrFail();
        Storage::disk('local')->assertExists($pembayaran->bukti_bayar);
    }
}
