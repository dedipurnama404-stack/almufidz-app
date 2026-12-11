@extends('layouts.admin')

@section('title', 'Pesanan')

@section('content')
@php
    use App\Models\Pembayaran;
    use App\Models\Pesanan;
    use App\Support\FormatHelper;

    $statusMap = [
        Pesanan::STATUS_MENUNGGU_PEMBAYARAN => ['Menunggu pembayaran', 'c-wait'],
        Pesanan::STATUS_DIVERIFIKASI        => ['Diverifikasi', 'c-ok'],
        Pesanan::STATUS_DIPROSES            => ['Diproses', 'c-prog'],
        Pesanan::STATUS_SELESAI             => ['Selesai', 'c-done'],
        Pesanan::STATUS_DIBATALKAN          => ['Dibatalkan', 'c-off'],
    ];
@endphp

<div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px">
    <div>
        <h1 style="font-size:28px">Pesanan</h1>
        <p class="muted" style="margin-top:4px;font-size:14px">Pesanan dari pelanggan dan yang dibuat admin.</p>
    </div>
</div>

<form method="GET" action="{{ route('admin.pesanan.index') }}" class="card" style="padding:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end">
    <div style="flex:2 1 240px">
        <label for="q">Cari</label>
        <input id="q" name="q" type="text" value="{{ $cari }}" placeholder="ID pesanan, nama, atau nomor HP pelanggan">
    </div>

    <div style="flex:1 1 180px">
        <label for="pembayaran">Pembayaran</label>
        <select id="pembayaran" name="pembayaran" onchange="this.form.submit()">
            <option value="">Semua</option>
            <option value="belum_bayar" {{ $pembayaranFilter === 'belum_bayar' ? 'selected' : '' }}>Belum bayar</option>
            <option value="menunggu" {{ $pembayaranFilter === 'menunggu' ? 'selected' : '' }}>Menunggu verifikasi</option>
            <option value="diterima" {{ $pembayaranFilter === 'diterima' ? 'selected' : '' }}>Diterima</option>
            <option value="ditolak" {{ $pembayaranFilter === 'ditolak' ? 'selected' : '' }}>Ditolak</option>
        </select>
    </div>

    <div style="flex:1 1 180px">
        <label for="status">Status pesanan</label>
        <select id="status" name="status" onchange="this.form.submit()">
            <option value="">Semua status</option>
            @foreach ($statusMap as $key => [$label, $_cls])
                <option value="{{ $key }}" {{ $statusFilter === $key ? 'selected' : '' }}>{{ $label }}</option>
            @endforeach
        </select>
    </div>

    <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn-p">Cari</button>
        @if ($cari !== '' || $statusFilter !== '' || $pembayaranFilter !== '')
            <a href="{{ route('admin.pesanan.index') }}" class="btn btn-s">Reset</a>
        @endif
    </div>
</form>

<div class="card" style="overflow:hidden">
    <div class="table-wrap">
        <table class="data-table" style="min-width:740px">
            <thead>
                <tr>
                    <th>ID pesanan</th>
                    <th>Pelanggan</th>
                    <th>Item</th>
                    <th>Total</th>
                    <th>Pembayaran</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pesananList as $pesanan)
                    @php
                        [$statusLabel, $statusCls] = $statusMap[$pesanan->status] ?? [$pesanan->status, 'c-off'];
                        $bayarTerbaru = $pesanan->pembayaranTerbaru;
                        $jumlahRiwayat = $pesanan->pembayaran->count();
                        $grouped = $pesanan->detail->groupBy('sku');
                        $produkPertama = $grouped->first()?->first()?->katalog?->nama_produk ?? $grouped->keys()->first();
                        $tambahanProduk = max(0, $grouped->count() - 1);
                        $ringkasUkuran = $pesanan->detail->map(fn($d) => "{$d->ukuran} × {$d->jumlah}")->implode(', ');
                    @endphp
                    <tr>
                        <td>
                            <div style="font-weight:600;white-space:nowrap">{{ $pesanan->id_pesanan }}</div>
                            <div class="muted" style="font-size:12px">
                                {{ FormatHelper::tanggal($pesanan->tanggal_pesan) }}
                                @if ($pesanan->id_admin)
                                    · dibuat admin
                                @endif
                            </div>
                        </td>
                        <td>
                            <div style="font-weight:600">{{ $pesanan->pelanggan?->nama ?? '-' }}</div>
                            <div class="muted" style="font-size:12px">{{ $pesanan->pelanggan?->no_hp ?? '-' }}</div>
                        </td>
                        <td>
                            <div>
                                {{ $produkPertama }}
                                @if ($tambahanProduk > 0)
                                    <span class="muted">+ {{ $tambahanProduk }} produk</span>
                                @endif
                            </div>
                            <div class="muted" style="font-size:12px">{{ $ringkasUkuran }}</div>
                        </td>
                        <td style="font-weight:600;white-space:nowrap">{{ FormatHelper::rupiah($pesanan->total_harga) }}</td>
                        <td>
                            @if (! $bayarTerbaru)
                                <span class="chip c-off">Belum bayar</span>
                            @elseif ($bayarTerbaru->status_verifikasi === Pembayaran::VERIFIKASI_MENUNGGU)
                                <span class="chip c-wait">Menunggu verifikasi{{ $jumlahRiwayat > 1 ? " (#{$jumlahRiwayat})" : '' }}</span>
                            @elseif ($bayarTerbaru->status_verifikasi === Pembayaran::VERIFIKASI_DITERIMA)
                                <span class="chip c-done">
                                    Diterima{{ $bayarTerbaru->metode === Pembayaran::METODE_TUNAI ? ' (tunai)' : '' }}
                                </span>
                            @else
                                <span class="chip c-bad">Ditolak (#{{ $jumlahRiwayat }})</span>
                            @endif
                        </td>
                        <td>
                            <span class="chip {{ $statusCls }}">{{ $statusLabel }}</span>
                        </td>
                        <td>
                            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:6px">
                                <a class="btn btn-s btn-sm" href="{{ route('admin.pesanan.show', $pesanan->id_pesanan) }}">Lihat</a>
                                @if ($pesanan->status === Pesanan::STATUS_DIPROSES)
                                    <form
                                        method="POST"
                                        action="{{ route('admin.pesanan.selesaikan', $pesanan->id_pesanan) }}"
                                        style="margin:0"
                                        onsubmit="return confirm('Selesaikan pesanan {{ $pesanan->id_pesanan }} sekarang?')"
                                    >
                                        @csrf
                                        <input type="hidden" name="dari" value="index">
                                        <input type="hidden" name="q" value="{{ $cari }}">
                                        <input type="hidden" name="status" value="{{ $statusFilter }}">
                                        <input type="hidden" name="pembayaran" value="{{ $pembayaranFilter }}">
                                        <button type="submit" class="btn btn-p btn-sm">Selesaikan</button>
                                    </form>
                                @elseif (in_array($pesanan->status, [Pesanan::STATUS_MENUNGGU_PEMBAYARAN, Pesanan::STATUS_DIVERIFIKASI], true))
                                    <button
                                        type="button"
                                        class="btn btn-s btn-sm"
                                        disabled
                                        title="Pesanan hanya dapat diselesaikan jika sudah berstatus Diproses"
                                    >
                                        Selesaikan
                                    </button>
                                @endif
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:36px" class="muted">
                            Belum ada pesanan yang cocok dengan filter.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="muted" style="font-size:13px;padding:12px 16px;border-top:1px solid #EEF0F3">
        Menampilkan {{ $pesananList->count() }} dari {{ $totalSemua }} pesanan
    </div>
</div>
@endsection
