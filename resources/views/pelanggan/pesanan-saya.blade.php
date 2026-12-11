@extends('layouts.pelanggan')

@section('title', 'Pesanan Saya')

@section('content')
@php
    use App\Models\Pembayaran;
    use App\Models\Pesanan;
    use App\Support\FormatHelper;

    $statusLabels = [
        Pesanan::STATUS_MENUNGGU_PEMBAYARAN => ['Menunggu pembayaran', 'c-wait', 1],
        Pesanan::STATUS_DIVERIFIKASI        => ['Diverifikasi', 'c-ok', 2],
        Pesanan::STATUS_DIPROSES            => ['Diproses', 'c-prog', 3],
        Pesanan::STATUS_SELESAI             => ['Selesai', 'c-done', 4],
        Pesanan::STATUS_DIBATALKAN          => ['Dibatalkan', 'c-off', 0],
    ];
@endphp

<div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px">
    <div>
        <h1 style="font-size:30px">Pesanan saya</h1>
        <p class="muted" style="margin-top:6px;font-size:14px">Unggah bukti bayar, pantau riwayat verifikasi &amp; status pengerjaan, atau batalkan pesanan sebelum pembayaran dikonfirmasi.</p>
    </div>
    <a href="{{ route('pelanggan.katalog') }}" class="btn btn-p">+ Buat pesanan baru</a>
</div>

@if ($pesananList->isEmpty())
    <div class="card" style="padding:40px;text-align:center">
        <p style="font-size:16px;font-weight:600">Belum ada pesanan</p>
        <p class="muted" style="margin-top:6px;font-size:14px">Pilih produk di katalog untuk mulai memesan pakaian sablon.</p>
        <a href="{{ route('pelanggan.katalog') }}" class="btn btn-p" style="margin-top:18px">Lihat katalog</a>
    </div>
@else
    @foreach ($pesananList as $pesanan)
        @php
            [$labelStatus, $chipClass, $stepIndex] = $statusLabels[$pesanan->status] ?? [$pesanan->status, 'c-off', 0];
            $riwayatBayar = $pesanan->pembayaran; // sudah urut terbaru dulu
            $bayarTerbaru = $riwayatBayar->first();
            $totalBayar = $riwayatBayar->count();
            $produkGrouped = $pesanan->detail->groupBy('sku');
        @endphp

        <article class="card" style="padding:24px;display:flex;flex-direction:column;gap:18px">
            <div style="display:flex;flex-wrap:wrap;align-items:flex-start;justify-content:space-between;gap:12px">
                <div>
                    <h2 style="font-size:20px">{{ $pesanan->id_pesanan }}</h2>
                    <p class="muted" style="margin-top:4px;font-size:13px">
                        Dibuat {{ FormatHelper::tanggal($pesanan->tanggal_pesan) }}
                        · {{ $produkGrouped->count() }} produk
                        @if ($pesanan->file_desain)
                            · <a href="{{ route('berkas.desain', $pesanan->id_pesanan) }}" target="_blank" style="font-weight:600">desain sablon terlampir</a>
                        @else
                            · tanpa desain (polos)
                        @endif
                    </p>
                </div>

                <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px">
                    <span class="chip {{ $chipClass }}">{{ $labelStatus }}</span>
                    @if ($pesanan->bisaDibatalkanPelanggan())
                        <form method="POST" action="{{ route('pelanggan.pesanan.batalkan', $pesanan->id_pesanan) }}" style="margin:0" onsubmit="return confirm('Yakin ingin membatalkan pesanan {{ $pesanan->id_pesanan }}?')">
                            @csrf
                            <button type="submit" class="btn btn-d btn-sm">Batalkan pesanan</button>
                        </form>
                    @endif
                </div>
            </div>

            <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:flex-start;gap:12px;font-size:14px">
                <div style="display:flex;flex-direction:column;gap:4px">
                    <div style="font-weight:600">
                        @foreach ($produkGrouped as $sku => $items)
                            @php
                                $namaProduk = $items->first()->katalog?->nama_produk ?? $sku;
                                $ringkasUk = $items->map(fn($d) => "{$d->ukuran} × {$d->jumlah}")->implode(', ');
                            @endphp
                            <span>{{ $namaProduk }} ({{ $ringkasUk }})</span>@if (! $loop->last) <span class="muted"> + </span> @endif
                        @endforeach
                    </div>
                    @if ($pesanan->catatan)
                        <div class="muted" style="font-size:13px">Catatan: {{ $pesanan->catatan }}</div>
                    @endif
                </div>
                <div style="font-weight:700;font-size:18px;white-space:nowrap">{{ FormatHelper::rupiah($pesanan->total_harga) }}</div>
            </div>

            @if ($pesanan->status !== Pesanan::STATUS_DIBATALKAN)
                <div class="stepper">
                    @foreach ([1 => 'Menunggu pembayaran', 2 => 'Diverifikasi', 3 => 'Diproses', 4 => 'Selesai'] as $num => $stepText)
                        @php
                            $cls = $num < $stepIndex ? 'done' : ($num === $stepIndex ? 'cur' : '');
                        @endphp
                        <div class="st {{ $cls }}">
                            <span class="sn">{{ $num < $stepIndex ? '✓' : $num }}</span>
                            <span>{{ $stepText }}</span>
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Catatan Pembatalan --}}
            @if ($pesanan->status === Pesanan::STATUS_DIBATALKAN && $pesanan->catatan_pembatalan)
                <div style="background:#F8F9FB;border:1px solid #E3E6EB;border-radius:10px;padding:12px 14px;font-size:13px;color:#374151">
                    <strong>Catatan pembatalan:</strong> {{ $pesanan->catatan_pembatalan }}
                </div>
            @endif

            {{-- Riwayat Pembayaran (tampil semua baris dari terbaru ke terlama) --}}
            @if ($totalBayar > 0)
                <div style="display:flex;flex-direction:column;gap:10px">
                    @foreach ($riwayatBayar as $idx => $bayar)
                        @php
                            $nomorRiwayat = $totalBayar - $idx;
                        @endphp

                        @if ($bayar->status_verifikasi === Pembayaran::VERIFIKASI_DITOLAK)
                            <div style="background:#FEF2F2;border:1px solid #FECACA;border-radius:10px;padding:14px 16px;display:flex;flex-direction:column;gap:6px">
                                <div style="display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:8px">
                                    <span style="font-size:13px;font-weight:700;color:#991B1B">
                                        Riwayat pembayaran #{{ $nomorRiwayat }} — Ditolak admin ({{ FormatHelper::tanggal($bayar->updated_at, true) }})
                                    </span>
                                    <span class="chip c-bad">Ditolak</span>
                                </div>
                                @if ($bayar->catatan_admin)
                                    <p style="font-size:13px;color:#7F1D1D">Catatan admin: "{{ $bayar->catatan_admin }}"</p>
                                @endif
                                @if ($bayar->bukti_bayar)
                                    <div style="font-size:12px">
                                        <a href="{{ route('berkas.bukti', $bayar->id_pembayaran) }}" target="_blank" style="color:#991B1B;font-weight:600">Lihat bukti yang dikirim</a>
                                    </div>
                                @endif
                            </div>
                        @elseif ($bayar->status_verifikasi === Pembayaran::VERIFIKASI_MENUNGGU)
                            <div style="background:#FFFBEB;border:1px solid #F3E2A9;border-radius:10px;padding:14px 16px;display:flex;flex-wrap:wrap;justify-content:space-between;align-items:center;gap:10px">
                                <div style="font-size:13px;color:#92400E">
                                    <strong>Riwayat pembayaran #{{ $nomorRiwayat }}</strong> ({{ FormatHelper::tanggal($bayar->tanggal_bayar, true) }}) sedang menunggu verifikasi admin.
                                    @if ($bayar->bukti_bayar)
                                        · <a href="{{ route('berkas.bukti', $bayar->id_pembayaran) }}" target="_blank" style="color:#92400E;font-weight:600">Lihat bukti</a>
                                    @endif
                                </div>
                                <span class="chip c-wait">Menunggu verifikasi</span>
                            </div>
                        @elseif ($bayar->status_verifikasi === Pembayaran::VERIFIKASI_DITERIMA)
                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:10px;font-size:14px">
                                <span class="chip c-done">
                                    Pembayaran diterima{{ $bayar->metode === Pembayaran::METODE_TUNAI ? ' (tunai)' : '' }}
                                </span>
                                <span class="muted">Dikonfirmasi admin pada {{ FormatHelper::tanggal($bayar->updated_at) }}</span>
                                @if ($bayar->bukti_bayar)
                                    <a href="{{ route('berkas.bukti', $bayar->id_pembayaran) }}" target="_blank" style="font-size:13px;font-weight:600">Lihat bukti</a>
                                @endif
                            </div>
                        @endif
                    @endforeach
                </div>
            @endif

            {{-- Form Unggah / Unggah Ulang Bukti Bayar --}}
            @if ($pesanan->status === Pesanan::STATUS_MENUNGGU_PEMBAYARAN && (! $bayarTerbaru || $bayarTerbaru->status_verifikasi === Pembayaran::VERIFIKASI_DITOLAK))
                @php
                    $berikutnya = $totalBayar + 1;
                @endphp
                <form
                    method="POST"
                    action="{{ route('pelanggan.pesanan.upload-bukti', $pesanan->id_pesanan) }}"
                    enctype="multipart/form-data"
                    style="background:#FFFBEB;border:1px solid #F3E2A9;border-radius:10px;padding:16px;display:flex;flex-direction:column;gap:12px"
                >
                    @csrf
                    <p style="font-size:14px;line-height:1.55">
                        Transfer <strong>{{ FormatHelper::rupiah($pesanan->total_harga) }}</strong> ke
                        <strong>{{ config('toko.pembayaran.bank') }} {{ config('toko.pembayaran.rekening') }}</strong>
                        a.n. <strong>{{ config('toko.pembayaran.atas_nama') }}</strong>, lalu unggah bukti bayar
                        @if ($berikutnya > 1)
                            baru (tercatat sebagai riwayat #{{ $berikutnya }}).
                        @else
                            di bawah ini.
                        @endif
                    </p>

                    <div style="display:flex;flex-wrap:wrap;align-items:flex-end;gap:12px">
                        <div style="flex:1 1 260px">
                            <label for="bukti_{{ $pesanan->id_pesanan }}">
                                {{ $berikutnya > 1 ? 'Unggah ulang bukti bayar (JPG, PNG, PDF · maks 10 MB)' : 'Bukti bayar (JPG, PNG, PDF · maks 10 MB)' }}
                            </label>
                            <input id="bukti_{{ $pesanan->id_pesanan }}" name="bukti_bayar" type="file" accept=".jpg,.jpeg,.png,.pdf" required>
                        </div>
                        <button type="submit" class="btn btn-p">
                            {{ $berikutnya > 1 ? 'Kirim bukti bayar baru' : 'Kirim bukti bayar' }}
                        </button>
                    </div>
                </form>
            @endif
        </article>
    @endforeach
@endif
@endsection
