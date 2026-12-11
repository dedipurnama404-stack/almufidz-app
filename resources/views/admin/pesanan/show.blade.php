@extends('layouts.admin')

@section('title', 'Detail ' . $pesanan->id_pesanan)

@section('content')
@php
    use App\Models\Pembayaran;
    use App\Models\Pesanan;
    use App\Support\FormatHelper;

    $statusMap = [
        Pesanan::STATUS_MENUNGGU_PEMBAYARAN => ['Menunggu pembayaran', 'c-wait', 1],
        Pesanan::STATUS_DIVERIFIKASI        => ['Diverifikasi', 'c-ok', 2],
        Pesanan::STATUS_DIPROSES            => ['Diproses', 'c-prog', 3],
        Pesanan::STATUS_SELESAI             => ['Selesai', 'c-done', 4],
        Pesanan::STATUS_DIBATALKAN          => ['Dibatalkan', 'c-off', 0],
    ];
    [$statusLabel, $statusCls, $stepIndex] = $statusMap[$pesanan->status] ?? [$pesanan->status, 'c-off', 0];
    $riwayatBayar = $pesanan->pembayaran;
    $bayarTerbaru = $riwayatBayar->first();
    $totalBayar = $riwayatBayar->count();
    $produkCount = $pesanan->detail->pluck('sku')->unique()->count();
    $desainExt = $pesanan->file_desain ? strtolower(pathinfo($pesanan->file_desain, PATHINFO_EXTENSION)) : '';
    $desainIsImage = in_array($desainExt, ['jpg', 'jpeg', 'png', 'webp'], true);
@endphp

<div>
    <a href="{{ route('admin.pesanan.index') }}" style="display:inline-flex;align-items:center;min-height:36px;font-size:14px;font-weight:600">← Kembali ke pesanan</a>
    <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px;margin-top:4px">
        <h1 style="font-size:28px">{{ $pesanan->id_pesanan }}</h1>
        <span class="chip {{ $statusCls }}">{{ $statusLabel }}</span>
    </div>
    <p class="muted" style="margin-top:4px;font-size:14px">
        {{ $pesanan->id_admin ? "Dibuat admin ({$pesanan->id_admin})" : 'Dibuat pelanggan' }}
        pada {{ FormatHelper::tanggal($pesanan->tanggal_pesan, true) }} · {{ $produkCount }} produk
    </p>
</div>

{{-- Banner Kata Sandi Sementara jika baru mendaftarkan pelanggan lewat Buat Pesanan Admin --}}
@if (session('temp_password'))
    @php $tp = session('temp_password'); @endphp
    <div class="temp-pw-banner" id="banner-temp-pw">
        <div style="display:flex;flex-direction:column;gap:8px;flex:1 1 320px">
            <div style="font-size:14px;font-weight:600;color:#0B3B37">
                Kata sandi sementara untuk pelanggan baru: {{ $tp['nama'] }} ({{ $tp['id'] }} · {{ $tp['no_hp'] }})
            </div>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px">
                <span class="temp-pw-code">{{ $tp['password'] }}</span>
                <span style="font-size:13px;color:#0B3B37">Tampil sekali ini saja. Sampaikan ke pelanggan, yang wajib menggantinya saat masuk.</span>
            </div>
        </div>
        <button type="button" class="btn btn-s btn-sm" onclick="document.getElementById('banner-temp-pw').remove()">Tutup</button>
    </div>
@endif

{{-- Stepper --}}
@if ($pesanan->status !== Pesanan::STATUS_DIBATALKAN)
    <div class="card" style="padding:18px 20px">
        <div class="stepper">
            @foreach ([1 => 'Menunggu pembayaran', 2 => 'Diverifikasi', 3 => 'Diproses', 4 => 'Selesai'] as $num => $stepText)
                @php $cls = $num < $stepIndex ? 'done' : ($num === $stepIndex ? 'cur' : ''); @endphp
                <div class="st {{ $cls }}">
                    <span class="sn">{{ $num < $stepIndex ? '✓' : $num }}</span>
                    <span>{{ $stepText }}</span>
                </div>
            @endforeach
        </div>
    </div>
@else
    <div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:12px;padding:16px 20px;font-size:14px;color:#7F1D1D">
        <strong>Pesanan Dibatalkan</strong>
        @if ($pesanan->catatan_pembatalan)
            <p style="margin-top:4px">Catatan pembatalan: "{{ $pesanan->catatan_pembatalan }}"</p>
        @endif
    </div>
@endif

<div class="order-layout">
    {{-- Kolom Kiri --}}
    <div style="display:flex;flex-direction:column;gap:18px;min-width:0">
        {{-- Item Pesanan --}}
        <section class="card" style="overflow:hidden">
            <div style="padding:16px 20px;border-bottom:1px solid #E3E6EB">
                <h2 style="font-size:17px">Item pesanan</h2>
            </div>
            <div class="table-wrap">
                <table class="data-table" style="min-width:520px">
                    <thead>
                        <tr>
                            <th>Produk</th>
                            <th>Ukuran</th>
                            <th>Jumlah</th>
                            <th>Harga satuan</th>
                            <th>Subtotal</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($pesanan->detail as $item)
                            <tr>
                                <td>
                                    <div style="font-weight:600">{{ $item->katalog?->nama_produk ?? $item->sku }}</div>
                                    <div class="muted" style="font-size:12px">{{ $item->sku }}</div>
                                </td>
                                <td>{{ $item->ukuran }}</td>
                                <td>{{ $item->jumlah }}</td>
                                <td style="white-space:nowrap">{{ FormatHelper::rupiah($item->harga_satuan) }}</td>
                                <td style="font-weight:600;white-space:nowrap">{{ FormatHelper::rupiah($item->subtotal) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div style="display:flex;justify-content:space-between;align-items:center;padding:14px 20px;border-top:1px solid #E3E6EB;font-size:16px;font-weight:700">
                <span>Total pesanan</span>
                <span style="color:#0B3B37;font-size:18px">{{ FormatHelper::rupiah($pesanan->total_harga) }}</span>
            </div>
        </section>

        {{-- Desain Sablon --}}
        <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:14px">
            <h2 style="font-size:17px">Desain sablon</h2>

            @if ($pesanan->file_desain)
                <div class="preview-box">
                    @if ($desainIsImage)
                        <img src="{{ route('berkas.desain', $pesanan->id_pesanan) }}" alt="Desain sablon {{ $pesanan->id_pesanan }}">
                    @else
                        <div class="muted" style="text-align:center;font-size:13px">
                            File PDF: <strong>{{ basename($pesanan->file_desain) }}</strong><br>
                            <a href="{{ route('berkas.desain', $pesanan->id_pesanan) }}" target="_blank" style="font-weight:600">Buka pratinjau PDF</a>
                        </div>
                    @endif
                </div>
                <div style="display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px">
                    <span class="muted" style="font-size:13px">{{ basename($pesanan->file_desain) }}</span>
                    <div style="display:flex;gap:8px">
                        <a href="{{ route('berkas.desain', $pesanan->id_pesanan) }}" target="_blank" class="btn btn-s btn-sm">Buka</a>
                        <a href="{{ route('berkas.desain', [$pesanan->id_pesanan, 'unduh' => 1]) }}" class="btn btn-s btn-sm">Unduh file desain</a>
                    </div>
                </div>
            @else
                <div class="preview-box" style="min-height:90px">
                    <span class="muted" style="font-size:13px">Tidak ada file desain (pesanan pakaian polos).</span>
                </div>
            @endif

            <div style="border-top:1px solid #EEF0F3;padding-top:14px">
                <div class="muted" style="font-size:12px;font-weight:600">Catatan pelanggan</div>
                <p style="margin-top:4px;font-size:14px;line-height:1.55">{{ $pesanan->catatan ?: 'Tidak ada catatan khusus.' }}</p>
            </div>
        </section>

        {{-- Riwayat Pembayaran (multi-baris) --}}
        <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:12px">
            <div>
                <h2 style="font-size:17px">Riwayat pembayaran ({{ $totalBayar }} baris)</h2>
                <p class="muted" style="margin-top:2px;font-size:12px">Setiap unggahan bukti bayar tersimpan di baris baru.</p>
            </div>

            @if ($totalBayar === 0)
                <p class="muted" style="font-size:13px">Belum ada catatan pembayaran yang masuk.</p>
            @else
                @foreach ($riwayatBayar as $idx => $bayar)
                    @php
                        $noUrut = $totalBayar - $idx;
                        $bg = match ($bayar->status_verifikasi) {
                            Pembayaran::VERIFIKASI_DITERIMA => '#E6F4F1',
                            Pembayaran::VERIFIKASI_DITOLAK => '#FEF2F2',
                            default => '#FFFBEB',
                        };
                        $bd = match ($bayar->status_verifikasi) {
                            Pembayaran::VERIFIKASI_DITERIMA => '#B7DDD6',
                            Pembayaran::VERIFIKASI_DITOLAK => '#FECACA',
                            default => '#F3E2A9',
                        };
                        $chCls = match ($bayar->status_verifikasi) {
                            Pembayaran::VERIFIKASI_DITERIMA => 'c-done',
                            Pembayaran::VERIFIKASI_DITOLAK => 'c-bad',
                            default => 'c-wait',
                        };
                        $chTxt = match ($bayar->status_verifikasi) {
                            Pembayaran::VERIFIKASI_DITERIMA => 'Diterima',
                            Pembayaran::VERIFIKASI_DITOLAK => 'Ditolak',
                            default => 'Menunggu verifikasi',
                        };
                    @endphp
                    <div style="background:{{ $bg }};border:1px solid {{ $bd }};border-radius:10px;padding:12px 14px;display:flex;flex-direction:column;gap:6px">
                        <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px">
                            <span style="font-size:13px;font-weight:600">
                                #{{ $noUrut }} · {{ ucfirst($bayar->metode) }} {{ FormatHelper::rupiah($bayar->nominal) }} — {{ FormatHelper::tanggal($bayar->tanggal_bayar, true) }}
                            </span>
                            <span class="chip {{ $chCls }}">{{ $chTxt }}</span>
                        </div>

                        @if ($bayar->bukti_bayar)
                            <div style="font-size:12px">
                                <a href="{{ route('berkas.bukti', $bayar->id_pembayaran) }}" target="_blank" style="font-weight:600">
                                    {{ basename($bayar->bukti_bayar) }} (lihat bukti)
                                </a>
                            </div>
                        @endif

                        @if ($bayar->status_verifikasi === Pembayaran::VERIFIKASI_DITOLAK && $bayar->catatan_admin)
                            <div style="font-size:12px;color:#7F1D1D">
                                Catatan penolakan ({{ $bayar->id_admin ?? 'Admin' }}): "{{ $bayar->catatan_admin }}"
                            </div>
                        @elseif ($bayar->status_verifikasi === Pembayaran::VERIFIKASI_DITERIMA)
                            <div style="font-size:12px;color:#0B3B37">
                                Dikonfirmasi oleh {{ $bayar->admin?->nama ?? $bayar->id_admin }} pada {{ FormatHelper::tanggal($bayar->updated_at, true) }}
                            </div>
                        @endif
                    </div>
                @endforeach
            @endif
        </section>
    </div>

    {{-- Kolom Kanan --}}
    <div style="display:flex;flex-direction:column;gap:16px">
        {{-- Pelanggan --}}
        <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:10px">
            <h2 style="font-size:17px">Pelanggan</h2>
            <div style="font-size:15px;font-weight:600">{{ $pesanan->pelanggan?->nama ?? '-' }}</div>
            <div class="kv-row"><span class="muted">ID Pelanggan</span><strong>{{ $pesanan->pelanggan?->id_pelanggan ?? '-' }}</strong></div>
            <div class="kv-row"><span class="muted">Nomor HP</span><span>{{ $pesanan->pelanggan?->no_hp ?? '-' }}</span></div>
            <div class="kv-row"><span class="muted">Email</span><span>{{ $pesanan->pelanggan?->email ?: '—' }}</span></div>
            @if ($pesanan->pelanggan?->alamat)
                <div class="muted" style="font-size:12px;border-top:1px solid #EEF0F3;padding-top:8px">{{ $pesanan->pelanggan->alamat }}</div>
            @endif
        </section>

        {{-- Verifikasi Pembayaran --}}
        @if ($pesanan->status === Pesanan::STATUS_MENUNGGU_PEMBAYARAN)
            <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:12px">
                @if ($bayarTerbaru && $bayarTerbaru->status_verifikasi === Pembayaran::VERIFIKASI_MENUNGGU)
                    @php
                        $buktiExt = $bayarTerbaru->bukti_bayar ? strtolower(pathinfo($bayarTerbaru->bukti_bayar, PATHINFO_EXTENSION)) : '';
                        $buktiIsImg = in_array($buktiExt, ['jpg', 'jpeg', 'png', 'webp'], true);
                    @endphp
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                        <h2 style="font-size:17px">Verifikasi pembayaran #{{ $totalBayar }}</h2>
                        <span class="chip c-wait">Menunggu</span>
                    </div>

                    <div class="kv-row"><span class="muted">Metode</span><span>{{ ucfirst($bayarTerbaru->metode) }}</span></div>
                    <div class="kv-row"><span class="muted">Nominal</span><strong>{{ FormatHelper::rupiah($bayarTerbaru->nominal) }}</strong></div>
                    <div class="kv-row"><span class="muted">Tanggal bayar</span><span>{{ FormatHelper::tanggal($bayarTerbaru->tanggal_bayar, true) }}</span></div>

                    @if ($bayarTerbaru->bukti_bayar)
                        <div class="preview-box" style="min-height:130px">
                            @if ($buktiIsImg)
                                <a href="{{ route('berkas.bukti', $bayarTerbaru->id_pembayaran) }}" target="_blank">
                                    <img src="{{ route('berkas.bukti', $bayarTerbaru->id_pembayaran) }}" alt="Bukti transfer">
                                </a>
                            @else
                                <a href="{{ route('berkas.bukti', $bayarTerbaru->id_pembayaran) }}" target="_blank" style="font-weight:600;font-size:13px">
                                    Buka PDF bukti transfer
                                </a>
                            @endif
                        </div>
                    @endif

                    {{-- Simulasi dampak stok --}}
                    <div style="background:{{ $stokCukup ? '#E6F4F1' : '#FEF2F2' }};border:1px solid {{ $stokCukup ? '#B7DDD6' : '#FECACA' }};border-radius:8px;padding:10px 12px;font-size:12px;line-height:1.55;color:{{ $stokCukup ? '#0B3B37' : '#7F1D1D' }}">
                        <strong>{{ $stokCukup ? 'Cek stok mencukupi:' : 'Stok tidak mencukupi:' }}</strong>
                        @foreach ($stokInfo as $si)
                            <div>
                                • {{ $si['nama_produk'] }} ({{ $si['ukuran'] }}): {{ $si['stok_sekarang'] }}
                                @if ($si['cukup'])
                                    → {{ $si['sisa'] }}
                                @else
                                    (kurang {{ abs($si['sisa']) }} pcs — tambah stok dulu)
                                @endif
                            </div>
                        @endforeach
                    </div>

                    <form method="POST" action="{{ route('admin.pesanan.terima-pembayaran', $pesanan->id_pesanan) }}">
                        @csrf
                        <button type="submit" class="btn btn-p btn-full" {{ ! $stokCukup ? 'disabled' : '' }}>
                            Terima pembayaran
                        </button>
                    </form>

                    <div class="divider"></div>

                    <form method="POST" action="{{ route('admin.pesanan.tolak-pembayaran', $pesanan->id_pesanan) }}" style="display:flex;flex-direction:column;gap:10px">
                        @csrf
                        <div>
                            <label for="catatan_admin">Catatan penolakan (wajib jika menolak)</label>
                            <textarea id="catatan_admin" name="catatan_admin" rows="2" placeholder="Tulis alasan penolakan bukti bayar..." required>{{ old('catatan_admin') }}</textarea>
                        </div>
                        <button type="submit" class="btn btn-d btn-full">Tolak bukti bayar</button>
                    </form>
                @else
                    <div style="display:flex;justify-content:space-between;align-items:center;gap:8px">
                        <h2 style="font-size:17px">Pembayaran</h2>
                        <span class="chip {{ $bayarTerbaru ? 'c-bad' : 'c-off' }}">
                            {{ $bayarTerbaru ? 'Menunggu unggah ulang' : 'Belum bayar' }}
                        </span>
                    </div>
                    <p class="muted" style="font-size:13px;line-height:1.5">
                        Belum ada bukti transfer baru yang menunggu verifikasi. Jika pelanggan membayar tunai langsung di toko, Anda dapat langsung mengonfirmasinya di bawah ini.
                    </p>
                    <form method="POST" action="{{ route('admin.pesanan.konfirmasi-tunai', $pesanan->id_pesanan) }}" onsubmit="return confirm('Konfirmasi pembayaran tunai {{ FormatHelper::rupiah($pesanan->total_harga) }} dan kurangi stok sekarang?')">
                        @csrf
                        <button type="submit" class="btn btn-p btn-full" {{ ! $stokCukup ? 'disabled' : '' }}>
                            Konfirmasi pembayaran tunai
                        </button>
                    </form>
                @endif
            </section>
        @endif

        {{-- Ubah Status Pengerjaan --}}
        <section class="card" style="padding:20px;display:flex;flex-direction:column;gap:12px">
            <h2 style="font-size:17px">Ubah status pengerjaan</h2>

            @if ($pesanan->status === Pesanan::STATUS_DIVERIFIKASI)
                <form method="POST" action="{{ route('admin.pesanan.ubah-status', $pesanan->id_pesanan) }}" style="display:flex;flex-direction:column;gap:10px">
                    @csrf
                    <div>
                        <label for="status_baru">Status pesanan</label>
                        <select id="status_baru" name="status_baru">
                            <option value="{{ Pesanan::STATUS_DIPROSES }}" selected>Diproses (sedang disablon)</option>
                            <option value="{{ Pesanan::STATUS_SELESAI }}" disabled>Selesai (aktif jika sudah Diproses)</option>
                        </select>
                    </div>
                    <p class="muted" style="font-size:12px;line-height:1.45">
                        Catatan: Status <strong>Selesai</strong> hanya dapat dipilih setelah pesanan berstatus <strong>Diproses</strong>.
                    </p>
                    <button type="submit" class="btn btn-p btn-full">Simpan perubahan status</button>
                </form>
            @elseif ($pesanan->status === Pesanan::STATUS_DIPROSES)
                <form method="POST" action="{{ route('admin.pesanan.ubah-status', $pesanan->id_pesanan) }}" style="display:flex;flex-direction:column;gap:10px" onsubmit="return confirm('Tandai pesanan {{ $pesanan->id_pesanan }} sebagai Selesai?')">
                    @csrf
                    <div>
                        <label for="status_baru">Status pesanan</label>
                        <select id="status_baru" name="status_baru">
                            <option value="{{ Pesanan::STATUS_DIPROSES }}" disabled>Diproses (status saat ini)</option>
                            <option value="{{ Pesanan::STATUS_SELESAI }}" selected>Selesai (sudah diserahkan)</option>
                        </select>
                    </div>
                    <button type="submit" class="btn btn-p btn-full">Selesaikan pesanan</button>
                </form>
            @else
                <div>
                    <label for="us_dis">Status pesanan</label>
                    <select id="us_dis" disabled>
                        @if ($pesanan->status === Pesanan::STATUS_MENUNGGU_PEMBAYARAN)
                            <option selected>Diproses (aktif setelah pembayaran diterima)</option>
                            <option>Selesai (aktif jika sudah Diproses)</option>
                        @elseif ($pesanan->status === Pesanan::STATUS_SELESAI)
                            <option selected>Selesai (sudah diserahkan)</option>
                        @else
                            <option selected>Pesanan dibatalkan</option>
                        @endif
                    </select>
                </div>
                <p class="muted" style="font-size:12px;line-height:1.45">
                    @if ($pesanan->status === Pesanan::STATUS_MENUNGGU_PEMBAYARAN)
                        Status berubah berurutan setelah pembayaran diterima: <strong>Diverifikasi → Diproses → Selesai</strong>.
                    @else
                        Tidak ada tahap status berikutnya.
                    @endif
                </p>
            @endif
        </section>

        {{-- Batalkan Pesanan (Wajib Catatan) --}}
        @if ($pesanan->bisaDibatalkanAdmin())
            <section class="card" style="background:#FEF2F2;border-color:#FECACA;padding:20px;display:flex;flex-direction:column;gap:10px">
                <h2 style="font-size:17px;color:#991B1B">Batalkan pesanan</h2>
                <p style="font-size:12px;line-height:1.5;color:#4B5563">
                    Admin wajib mengisi catatan pembatalan.
                    @if ($pesanan->sudahKurangiStok())
                        <strong>Pesanan ini sudah terverifikasi, sehingga seluruh stok produk otomatis dikembalikan.</strong>
                    @else
                        Stok belum dikurangi sehingga tidak ada perubahan stok.
                    @endif
                </p>
                <form method="POST" action="{{ route('admin.pesanan.batalkan', $pesanan->id_pesanan) }}" style="display:flex;flex-direction:column;gap:10px" onsubmit="return confirm('Yakin membatalkan pesanan {{ $pesanan->id_pesanan }}?')">
                    @csrf
                    <textarea name="catatan_pembatalan" rows="2" placeholder="Tulis alasan pembatalan pesanan (wajib)..." required style="border-color:#F0B4AE">{{ old('catatan_pembatalan') }}</textarea>
                    <button type="submit" class="btn btn-danger-solid btn-full">Batalkan pesanan ini</button>
                </form>
            </section>
        @endif
    </div>
</div>
@endsection
