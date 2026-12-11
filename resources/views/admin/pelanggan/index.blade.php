@extends('layouts.admin')

@section('title', 'Pelanggan')

@section('content')
@php
    $bukaModalTambah = $errors->hasAny(['nama', 'no_hp', 'email', 'alamat']) || request()->boolean('tambah');
@endphp

<div style="display:flex;flex-wrap:wrap;align-items:flex-end;justify-content:space-between;gap:16px">
    <div>
        <h1 style="font-size:28px">Pelanggan</h1>
        <p class="muted" style="margin-top:4px;font-size:14px">Kelola akun pelanggan, tambah pelanggan, dan reset kata sandi.</p>
    </div>
    <button type="button" id="btn-buka-tambah-pelanggan" class="btn btn-p">+ Tambah pelanggan baru</button>
</div>

{{-- Banner Kata Sandi Sementara (tampil sekali) --}}
@if (session('temp_password'))
    @php $tp = session('temp_password'); @endphp
    <div class="temp-pw-banner" id="banner-temp-pw">
        <div style="display:flex;flex-direction:column;gap:8px;flex:1 1 320px">
            <div style="font-size:14px;font-weight:600;color:#0B3B37">
                Kata sandi sementara untuk {{ $tp['nama'] }} ({{ $tp['id'] }})
            </div>
            <div style="display:flex;flex-wrap:wrap;align-items:center;gap:12px">
                <span class="temp-pw-code">{{ $tp['password'] }}</span>
                <span style="font-size:13px;color:#0B3B37">Tampil sekali ini saja. Sampaikan ke pelanggan, yang wajib menggantinya saat masuk.</span>
            </div>
        </div>
        <button type="button" class="btn btn-s btn-sm" onclick="document.getElementById('banner-temp-pw').remove()">Tutup</button>
    </div>
@endif

{{-- Filter --}}
<form method="GET" action="{{ route('admin.pelanggan.index') }}" class="card" style="padding:16px;display:flex;flex-wrap:wrap;gap:12px;align-items:flex-end">
    <div style="flex:2 1 260px">
        <label for="q">Cari</label>
        <input id="q" name="q" type="text" value="{{ $cari }}" placeholder="ID, nama, email, atau nomor HP">
    </div>

    <div style="flex:1 1 180px">
        <label for="status">Status akun</label>
        <select id="status" name="status" onchange="this.form.submit()">
            <option value="">Semua</option>
            <option value="aktif" {{ $statusFilter === 'aktif' ? 'selected' : '' }}>Aktif</option>
            <option value="nonaktif" {{ $statusFilter === 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
        </select>
    </div>

    <div style="display:flex;gap:8px">
        <button type="submit" class="btn btn-p">Cari</button>
        @if ($cari !== '' || $statusFilter !== '')
            <a href="{{ route('admin.pelanggan.index') }}" class="btn btn-s">Reset</a>
        @endif
    </div>
</form>

{{-- Tabel Pelanggan --}}
<div class="card" style="overflow:hidden">
    <div class="table-wrap">
        <table class="data-table" style="min-width:740px">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nama</th>
                    <th>Email</th>
                    <th>Nomor HP</th>
                    <th>Pesanan</th>
                    <th>Status</th>
                    <th style="text-align:center">Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($pelangganList as $plg)
                    <tr>
                        <td style="font-weight:600;white-space:nowrap">{{ $plg->id_pelanggan }}</td>
                        <td>
                            <div style="font-weight:600">{{ $plg->nama }}</div>
                            @if ($plg->wajib_ganti_password)
                                <div style="margin-top:4px">
                                    <span class="chip c-wait" style="height:22px;font-size:11px;padding:0 8px">Wajib ganti kata sandi</span>
                                </div>
                            @endif
                        </td>
                        <td class="{{ $plg->email ? '' : 'muted' }}">{{ $plg->email ?: '—' }}</td>
                        <td style="white-space:nowrap">{{ $plg->no_hp }}</td>
                        <td style="white-space:nowrap">{{ $plg->pesanan_count }} pesanan</td>
                        <td>
                            <span class="chip {{ $plg->status === 'aktif' ? 'c-done' : 'c-off' }}">
                                {{ $plg->status === 'aktif' ? 'Aktif' : 'Nonaktif' }}
                            </span>
                        </td>
                        <td style="text-align:center;vertical-align:middle">
                            <div style="display:flex;gap:8px;flex-wrap:nowrap;align-items:center;justify-content:center">
                                <form method="POST" action="{{ route('admin.pelanggan.reset-password', $plg->id_pelanggan) }}" style="margin:0;display:inline-flex" onsubmit="return confirm('Buat kata sandi sementara baru untuk {{ $plg->nama }}?')">
                                    @csrf
                                    <button type="submit" class="btn btn-s btn-sm">Reset sandi</button>
                                </form>

                                <form method="POST" action="{{ route('admin.pelanggan.toggle-status', $plg->id_pelanggan) }}" style="margin:0;display:inline-flex" onsubmit="return confirm('Ubah status akun {{ $plg->nama }}?')">
                                    @csrf
                                    @if ($plg->status === 'aktif')
                                        <button type="submit" class="btn btn-d btn-sm">Nonaktifkan</button>
                                    @else
                                        <button type="submit" class="btn btn-soft btn-sm">Aktifkan</button>
                                    @endif
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" style="text-align:center;padding:36px" class="muted">
                            Tidak ada data pelanggan yang cocok.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="muted" style="font-size:13px;padding:12px 16px;border-top:1px solid #EEF0F3">
        Menampilkan {{ $pelangganList->count() }} dari {{ $totalSemua }} pelanggan
    </div>
</div>

{{-- Modal Tambah Pelanggan Baru (hanya muncul saat tombol + Tambah pelanggan baru diklik) --}}
<div id="modal-tambah-pelanggan" class="modal-backdrop" {{ $bukaModalTambah ? '' : 'hidden' }}>
    <section class="modal-card" role="dialog" aria-modal="true" aria-labelledby="judul-modal-pelanggan">
        <div style="display:flex;align-items:flex-start;justify-content:space-between;gap:12px">
            <div>
                <h2 id="judul-modal-pelanggan" style="font-size:18px">Tambah pelanggan baru</h2>
                <p class="muted" style="margin-top:4px;font-size:13px">Kata sandi sementara otomatis dibuat dan tampil sekali setelah disimpan.</p>
            </div>
            <button type="button" class="modal-close" id="btn-x-modal-pelanggan" aria-label="Tutup">&times;</button>
        </div>

        <form method="POST" action="{{ route('admin.pelanggan.store') }}" style="display:flex;flex-direction:column;gap:14px">
            @csrf

            <div class="form-grid-2">
                <div>
                    <label for="add_nama">Nama lengkap *</label>
                    <input id="add_nama" name="nama" type="text" value="{{ old('nama') }}" placeholder="Nama pelanggan" required>
                </div>
                <div>
                    <label for="add_no_hp">Nomor HP * (format 08)</label>
                    <input id="add_no_hp" name="no_hp" type="tel" value="{{ old('no_hp') }}" placeholder="08xxxxxxxxxx" required>
                </div>
            </div>

            <div>
                <label for="add_email">Email (opsional)</label>
                <input id="add_email" name="email" type="email" value="{{ old('email') }}" placeholder="email@contoh.com">
            </div>

            <div>
                <label for="add_alamat">Alamat (opsional)</label>
                <input id="add_alamat" name="alamat" type="text" value="{{ old('alamat') }}" placeholder="Alamat lengkap pelanggan...">
            </div>

            <div style="display:flex;flex-wrap:wrap;justify-content:flex-end;gap:10px;margin-top:4px">
                <button type="button" id="btn-batal-modal-pelanggan" class="btn btn-s">Batal</button>
                <button type="submit" class="btn btn-p">Simpan pelanggan</button>
            </div>
        </form>
    </section>
</div>
@endsection

@push('scripts')
<script>
(function () {
    const modal = document.getElementById('modal-tambah-pelanggan');
    const btnBuka = document.getElementById('btn-buka-tambah-pelanggan');
    const btnX = document.getElementById('btn-x-modal-pelanggan');
    const btnBatal = document.getElementById('btn-batal-modal-pelanggan');
    const inpNama = document.getElementById('add_nama');

    function bukaModal() {
        modal.hidden = false;
        if (inpNama) inpNama.focus();
    }

    function tutupModal() {
        modal.hidden = true;
    }

    if (btnBuka) btnBuka.addEventListener('click', bukaModal);
    if (btnX) btnX.addEventListener('click', tutupModal);
    if (btnBatal) btnBatal.addEventListener('click', tutupModal);
    if (modal) {
        modal.addEventListener('click', (e) => {
            if (e.target === modal) tutupModal();
        });
    }
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape' && modal && !modal.hidden) {
            tutupModal();
        }
    });
})();
</script>
@endpush
